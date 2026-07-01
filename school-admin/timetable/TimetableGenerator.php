<?php
class TimetableGenerator {
    private $conn;
    private $school_id;
    private $settings;
    private $slots = [];
    private $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    // In-memory data
    private $classes = [];
    private $sections = [];
    private $subjects = [];
    private $teacher_subjects = [];
    private $teachers = [];
    private $rooms = [];
    
    // State of generation
    private $timetable = [];
    private $teacher_schedule = []; // [teacher_id][day][slot_index] = class_id
    private $room_schedule = []; // [room_id][day][slot_index] = class_id
    private $teacher_daily_load = []; // [teacher_id][day] = int
    
    private $errors = [];

    public function __construct($conn, $school_id) {
        $this->conn = $conn;
        $this->school_id = $school_id;
    }

    public function generate() {
        $this->loadData();
        
        if (empty($this->settings)) {
            $this->errors[] = "School Timings are not configured. Please setup Timetable Settings first.";
            return false;
        }
        
        $this->calculateSlots();
        
        if (empty($this->slots)) {
            $this->errors[] = "No valid time slots could be generated based on the school timings.";
            return false;
        }

        // Initialize state if not already populated by locked timetables
        foreach ($this->teachers as $t) {
            if (!isset($this->teacher_schedule[$t['id']])) {
                $this->teacher_schedule[$t['id']] = [];
            }
            if (!isset($this->teacher_daily_load[$t['id']])) {
                $this->teacher_daily_load[$t['id']] = [];
            }
        }
        
        // Populate state from locked timetables
        foreach ($this->timetable as $entry) {
            if (isset($entry['is_locked']) && $entry['is_locked'] == 1) {
                $slot_idx = null;
                foreach ($this->slots as $idx => $s) {
                    if ($s['start'] == $entry['start_time']) {
                        $slot_idx = $idx;
                        break;
                    }
                }
                
                if ($slot_idx !== null) {
                    $this->teacher_schedule[$entry['teacher_id']][$entry['day_name']][$slot_idx] = $entry['class_id'];
                    if ($entry['room_id']) {
                        $this->room_schedule[$entry['room_id']][$entry['day_name']][$slot_idx] = $entry['class_id'];
                    }
                    if (!isset($this->teacher_daily_load[$entry['teacher_id']][$entry['day_name']])) {
                        $this->teacher_daily_load[$entry['teacher_id']][$entry['day_name']] = 0;
                    }
                    $this->teacher_daily_load[$entry['teacher_id']][$entry['day_name']] += 1;
                }
            }
        }

        // Main greedy scheduling loop
        foreach ($this->classes as $class) {
            $class_id = $class['id'];
            $class_subjects = $this->subjects[$class_id] ?? [];
            
            $sections_for_class = $this->sections[$class_id] ?? [['id' => null, 'section_name' => '']];
            
            foreach ($sections_for_class as $section) {
                // Build a list of required periods for this section
                $periods_to_schedule = [];
                foreach ($class_subjects as $sub) {
                    $theory_count = (int)$sub['weekly_lectures'];
                    $locked_theory = 0;
                    $locked_labs = 0;
                    
                    // Count locked periods for this subject/section
                    foreach ($this->timetable as $t) {
                        if (isset($t['is_locked']) && $t['is_locked'] == 1 && $t['class_id'] == $class_id && $t['section_id'] == $section['id'] && $t['subject_id'] == $sub['id']) {
                            if ($t['is_practical']) {
                                // Since a lab is multiple periods but represents 1 lab session, we should count distinct start times?
                                // Actually, manual labs are added per session. Let's just say we found a locked lab.
                                $locked_labs++; 
                            } else {
                                $locked_theory++;
                            }
                        }
                    }
                    // Since a lab of duration 2 has 2 locked entries, locked_labs will be 2.
                    // We divide by duration to get number of sessions
                    $lab_duration = (int)($sub['lab_duration_periods'] ?? 2);
                    $locked_lab_sessions = $lab_duration > 0 ? floor($locked_labs / $lab_duration) : $locked_labs;
                    
                    $theory_count = max(0, $theory_count - $locked_theory);
                    for ($i=0; $i<$theory_count; $i++) {
                        $periods_to_schedule[] = ['type' => 'theory', 'subject' => $sub];
                    }
                    
                    $lab_count = (int)($sub['weekly_labs'] ?? 0);
                    // If they created 3 batches for a 1-lab requirement, locked_lab_sessions = 3.
                    // max(0, 1 - 3) = 0. So AI schedules 0 additional labs. Perfect!
                    $lab_count = max(0, $lab_count - $locked_lab_sessions);
                    for ($i=0; $i<$lab_count; $i++) {
                        $periods_to_schedule[] = ['type' => 'lab', 'subject' => $sub];
                    }
                }
                
                // Randomize to get different timetables and avoid deterministic dead ends
                shuffle($periods_to_schedule);

                // Attempt to schedule each period
                foreach ($periods_to_schedule as $period_data) {
                    $scheduled = $this->schedulePeriod($class, $section, $period_data['subject'], $period_data['type']);
                    if (!$scheduled) {
                        $section_lbl = $section['id'] ? " Section '{$section['section_name']}'" : "";
                        $type_lbl = $period_data['type'] == 'lab' ? 'Lab' : 'Lecture';
                        $this->errors[] = "Could not schedule $type_lbl for '{$period_data['subject']['subject_name']}' in Class '{$class['class_name']}'$section_lbl. Conflicts with constraints.";
                    }
                }
            }
        }
        
        if (!empty($this->errors)) {
            return false;
        }
        
        $this->saveToDatabase();
        return true;
    }
    
    private function schedulePeriod($class, $section, $subject, $type) {
        $teacher_id = $this->getAssignedTeacher($class['id'], $subject['id']);
        if (!$teacher_id) return false;
        $teacher = $this->teachers[$teacher_id] ?? null;
        if (!$teacher) return false;
        
        $is_lab = ($type === 'lab');
        $duration_periods = $is_lab ? (int)($subject['lab_duration_periods'] ?? 2) : 1;
        $room_id = $this->findRoom($class, $subject, $is_lab);
        
        $days_shuffled = $this->days;
        shuffle($days_shuffled);
        
        foreach ($days_shuffled as $day) {
            $slots_count = count($this->slots);
            for ($slot_index = 0; $slot_index <= $slots_count - $duration_periods; $slot_index++) {
                $can_schedule = true;
                
                for ($i = 0; $i < $duration_periods; $i++) {
                    $curr_slot = $slot_index + $i;
                    if ($this->isClassBusy($class['id'], $section['id'], $day, $curr_slot)) { $can_schedule = false; break; }
                    if ($this->isTeacherBusy($teacher_id, $day, $curr_slot)) { $can_schedule = false; break; }
                    if ($room_id && $this->isRoomBusy($room_id, $day, $curr_slot)) { $can_schedule = false; break; }
                }
                
                if (!$can_schedule) continue;
                
                $current_load = $this->teacher_daily_load[$teacher_id][$day] ?? 0;
                if ($current_load + $duration_periods > $teacher['max_daily_lectures']) continue;
                
                // Schedule it!
                for ($i = 0; $i < $duration_periods; $i++) {
                    $curr_slot = $slot_index + $i;
                    $this->timetable[] = [
                        'class_id' => $class['id'],
                        'section_id' => $section['id'],
                        'subject_id' => $subject['id'],
                        'teacher_id' => $teacher_id,
                        'room_id' => $room_id,
                        'day_name' => $day,
                        'start_time' => $this->slots[$curr_slot]['start'],
                        'end_time' => $this->slots[$curr_slot]['end'],
                        'is_practical' => $is_lab ? 1 : 0
                    ];
                    $this->teacher_schedule[$teacher_id][$day][$curr_slot] = $class['id'];
                    if ($room_id) {
                        $this->room_schedule[$room_id][$day][$curr_slot] = $class['id'];
                    }
                }
                
                $this->teacher_daily_load[$teacher_id][$day] = $current_load + $duration_periods;
                return true;
            }
        }
        
        return false;
    }
    
    private function isClassBusy($class_id, $section_id, $day, $slot_index) {
        foreach ($this->timetable as $entry) {
            if ($entry['class_id'] == $class_id && $entry['section_id'] == $section_id && $entry['day_name'] == $day && $entry['start_time'] == $this->slots[$slot_index]['start']) {
                return true;
            }
        }
        return false;
    }
    
    private function isTeacherBusy($teacher_id, $day, $slot_index) {
        return isset($this->teacher_schedule[$teacher_id][$day][$slot_index]);
    }
    
    private function isRoomBusy($room_id, $day, $slot_index) {
        return isset($this->room_schedule[$room_id][$day][$slot_index]);
    }
    
    private function getAssignedTeacher($class_id, $subject_id) {
        foreach ($this->teacher_subjects as $ts) {
            if ($ts['class_id'] == $class_id && $ts['subject_id'] == $subject_id) {
                return $ts['teacher_id'];
            }
        }
        return null; // Return a default or null
    }
    
    private function findRoom($class, $subject, $is_lab) {
        if ($is_lab) {
            foreach ($this->rooms as $r) {
                if ($r['is_lab'] && $r['lab_type'] == $subject['required_lab_type']) {
                    return $r['id'];
                }
            }
        } else {
            foreach ($this->rooms as $r) {
                if (!$r['is_lab']) return $r['id']; // Just pick first available classroom for simplicity in this greedy approach
            }
        }
        return null;
    }

    private function calculateSlots() {
        $start = strtotime($this->settings['start_time']);
        $end = strtotime($this->settings['end_time']);
        $duration = $this->settings['lecture_duration_mins'] * 60;
        
        $recess_start = strtotime($this->settings['recess_start_time']);
        $recess_end = strtotime($this->settings['recess_end_time']);
        
        $current = $start;
        while ($current + $duration <= $end) {
            $slot_end = $current + $duration;
            
            // Check if this slot overlaps with recess
            if ($recess_start && $recess_end) {
                if ($current >= $recess_start && $current < $recess_end) {
                    $current = $recess_end;
                    continue;
                }
                if ($slot_end > $recess_start && $slot_end <= $recess_end) {
                    $current = $recess_end;
                    continue;
                }
            }
            
            $this->slots[] = [
                'start' => date('H:i:s', $current),
                'end' => date('H:i:s', $slot_end)
            ];
            $current = $slot_end;
        }
    }

    private function loadData() {
        // Load Settings
        $stmt = $this->conn->prepare("SELECT * FROM timetable_settings WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        $this->settings = $stmt->fetch(PDO::FETCH_ASSOC);

        // Load Classes
        $stmt = $this->conn->prepare("SELECT * FROM classes WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        $this->classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Load Sections (School_id is 0 for sections in this app for some reason, so we fetch all or just join classes)
        // Wait, sections might have school_id=0 because of how it was inserted. Let's just fetch all sections.
        $stmt = $this->conn->prepare("SELECT * FROM sections");
        $stmt->execute();
        $this->sections = [];
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->sections[$row['class_id']][] = $row;
        }

        // Load Subjects Grouped by Class
        $stmt = $this->conn->prepare("SELECT * FROM subjects WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->subjects[$row['class_id']][] = $row;
        }
        
        // Load Teacher Subjects map
        $stmt = $this->conn->prepare("SELECT * FROM teacher_subjects");
        $stmt->execute();
        $this->teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Load Teachers
        $stmt = $this->conn->prepare("SELECT * FROM teachers WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Defaults if missing
            $row['max_daily_lectures'] = $row['max_daily_lectures'] ?? 6;
            $row['max_weekly_lectures'] = $row['max_weekly_lectures'] ?? 30;
            $this->teachers[$row['id']] = $row;
        }
        
        // Load Rooms
        $stmt = $this->conn->prepare("SELECT * FROM rooms WHERE school_id = ?");
        $stmt->execute([$this->school_id]);
        $this->rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Load Locked Manual Timetables (Batches)
        $stmt = $this->conn->prepare("SELECT * FROM timetable WHERE school_id = ? AND is_locked = 1");
        $stmt->execute([$this->school_id]);
        $locked = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($locked as $entry) {
            $this->timetable[] = $entry;
        }
    }
    
    private function saveToDatabase() {
        try {
            $this->conn->beginTransaction();
            
            // Clear existing generated timetable (keep locked manual batches)
            $stmt = $this->conn->prepare("DELETE FROM timetable WHERE school_id = ? AND is_locked = 0");
            $stmt->execute([$this->school_id]);
            
            $stmt = $this->conn->prepare("INSERT INTO timetable (school_id, class_id, section_id, batch_name, subject_id, teacher_id, room_id, day_name, start_time, end_time, is_practical, is_locked) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            
            foreach ($this->timetable as $t) {
                // Do not re-insert locked ones if they are in the array, but they shouldn't be in the $this->timetable array we build, because we skip them.
                if (isset($t['is_locked']) && $t['is_locked'] == 1) continue;
                
                $stmt->execute([
                    $this->school_id,
                    $t['class_id'],
                    $t['section_id'] ?? null,
                    $t['batch_name'] ?? null,
                    $t['subject_id'],
                    $t['teacher_id'],
                    $t['room_id'],
                    $t['day_name'],
                    $t['start_time'],
                    $t['end_time'],
                    $t['is_practical']
                ]);
            }
            
            $this->conn->commit();
        } catch (PDOException $e) {
            $this->conn->rollBack();
            $this->errors[] = "Database save failed: " . $e->getMessage();
        }
    }
    
    public function getErrors() {
        return $this->errors;
    }
}
