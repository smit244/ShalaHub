<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = 'Master Calendar - Partner Portal';
$page = 'calendar';
$topbarTitle = 'Calendar & Follow-ups';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Calendar', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<!-- FullCalendar CSS/JS -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .fc .fc-toolbar-title { font-size: 1.25rem; font-weight: 700; color: #1e293b; }
    .fc .fc-button-primary { background-color: #0ea5e9; border-color: #0ea5e9; font-weight: 600; text-transform: capitalize; }
    .fc .fc-button-primary:not(:disabled):active, .fc .fc-button-primary:not(:disabled).fc-button-active { background-color: #0284c7; border-color: #0284c7; }
    .fc .fc-button-primary:hover { background-color: #0284c7; }
    .fc-event { cursor: pointer; border-radius: 4px; padding: 2px 4px; border: none; font-size: 0.8rem; }
    .fc-theme-standard td, .fc-theme-standard th { border-color: #e2e8f0; }
    .fc-col-header-cell-cushion { padding: 8px !important; color: #64748b; font-size: 0.875rem; text-transform: uppercase; font-weight: 600; }
    .fc-daygrid-day-number { padding: 8px !important; color: #334155; font-weight: 500; }
    .fc-day-today { background-color: #f0f9ff !important; }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Master Calendar</h2>
            <p class="text-sm text-slate-500">Track all your demos, calls, and follow-ups in one place.</p>
        </div>
        <div class="flex gap-3">
            <span class="inline-flex items-center text-xs font-semibold text-slate-600 bg-white border border-slate-200 px-3 py-1.5 rounded-lg shadow-sm">
                <span class="w-3 h-3 rounded-full bg-blue-500 mr-2"></span> Follow-up
            </span>
            <span class="inline-flex items-center text-xs font-semibold text-slate-600 bg-white border border-slate-200 px-3 py-1.5 rounded-lg shadow-sm">
                <span class="w-3 h-3 rounded-full bg-emerald-500 mr-2"></span> Demo
            </span>
        </div>
    </div>

    <!-- Calendar Container -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 mb-8">
        <div id="calendar"></div>
    </div>
</main>

<!-- Event Details Modal -->
<div id="eventModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 id="modalTitle" class="text-lg font-bold text-slate-800 flex items-center">
                <i id="modalIcon" class="fa-solid mr-2 text-sky-500"></i> <span id="modalTypeTitle">Event Details</span>
            </h3>
            <button type="button" onclick="closeEventModal()" class="text-slate-400 hover:text-slate-600 transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="p-6">
            <div class="mb-4">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Lead / School</p>
                <p id="modalSchoolName" class="font-bold text-slate-800 text-lg"></p>
                <a id="modalLeadLink" href="#" class="text-sm font-semibold text-sky-600 hover:text-sky-700 hover:underline">View Lead Profile &rarr;</a>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Date</p>
                    <p id="modalDate" class="font-medium text-slate-700"></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Time</p>
                    <p id="modalTime" class="font-medium text-slate-700"></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Status</p>
                    <span id="modalStatus" class="px-2.5 py-0.5 rounded-full text-xs font-bold border"></span>
                </div>
            </div>

            <div class="mb-4 bg-slate-50 p-4 rounded-lg border border-slate-100">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Notes / Details</p>
                <p id="modalNotes" class="text-sm text-slate-700"></p>
            </div>
            
            <!-- Quick Actions Form -->
            <form id="eventActionForm" action="controllers/CalendarController.php" method="POST" class="mt-6 pt-4 border-t border-slate-100">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="update_event_status">
                <input type="hidden" id="modalEventId" name="event_id" value="">
                <input type="hidden" id="modalEventType" name="event_type" value="">
                
                <div class="flex flex-col gap-3">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Quick Action</label>
                    <div class="flex gap-2">
                        <select name="new_status" class="flex-1 px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none text-sm font-medium text-slate-700">
                            <option value="Completed">Mark as Completed</option>
                            <option value="Missed">Mark as Missed</option>
                            <option value="Cancelled">Cancel Event</option>
                        </select>
                        <button type="submit" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors">
                            Update
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let calendar;

    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
            },
            height: 'auto',
            navLinks: true, // can click day/week names to navigate views
            editable: false, // drag and drop not enabled by default to prevent accidental reschedules
            dayMaxEvents: true, // allow "more" link when too many events
            events: 'ajax_calendar.php', // Fetch from backend
            eventClick: function(info) {
                openEventModal(info.event);
            }
        });
        
        calendar.render();
    });

    function openEventModal(event) {
        const props = event.extendedProps;
        
        document.getElementById('modalEventId').value = event.id;
        document.getElementById('modalEventType').value = props.type; // 'follow_up' or 'demo'
        
        document.getElementById('modalSchoolName').textContent = props.school_name;
        document.getElementById('modalLeadLink').href = `leads/view.php?id=${props.lead_id}`;
        
        document.getElementById('modalDate').textContent = event.start.toLocaleDateString();
        document.getElementById('modalTime').textContent = event.start.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        
        // Status Badge Formatting
        const statusEl = document.getElementById('modalStatus');
        statusEl.textContent = props.status;
        statusEl.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold border';
        if(props.status === 'Completed') statusEl.classList.add('bg-emerald-100', 'text-emerald-800', 'border-emerald-200');
        else if(props.status === 'Pending') statusEl.classList.add('bg-amber-100', 'text-amber-800', 'border-amber-200');
        else statusEl.classList.add('bg-slate-100', 'text-slate-800', 'border-slate-200');
        
        // Dynamic Icon & Notes based on type
        const iconEl = document.getElementById('modalIcon');
        if (props.type === 'follow_up') {
            document.getElementById('modalTypeTitle').textContent = props.follow_up_type + ' Follow-up';
            document.getElementById('modalNotes').innerHTML = props.notes ? props.notes.replace(/\n/g, '<br>') : 'No notes provided.';
            iconEl.className = 'fa-solid fa-phone mr-2 text-blue-500';
        } else {
            document.getElementById('modalTypeTitle').textContent = 'Product Demo';
            document.getElementById('modalNotes').innerHTML = `
                <strong>Agenda:</strong> ${props.agenda || 'N/A'}<br>
                <strong>Presenter:</strong> ${props.presenter_name || 'Not Assigned'}<br>
                <strong>Link/Offline:</strong> ${props.is_offline == 1 ? 'Offline Visit' : (props.meeting_link ? `<a href="${props.meeting_link}" target="_blank" class="text-sky-600 hover:underline">Join Meeting</a>` : 'N/A')}
            `;
            iconEl.className = 'fa-solid fa-presentation-screen mr-2 text-emerald-500';
        }
        
        document.getElementById('eventModal').classList.remove('hidden');
    }

    function closeEventModal() {
        document.getElementById('eventModal').classList.add('hidden');
    }
    
    // Close modal on background click
    document.getElementById('eventModal').addEventListener('click', function(e) {
        if(e.target === this) {
            closeEventModal();
        }
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
