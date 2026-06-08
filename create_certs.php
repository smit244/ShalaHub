<?php
$base = file_get_contents('c:/xampp/htdocs/shalahub/office-executive/certificates/character.php');

$study = str_replace(
    ['Character Certificate', 'has been a bonafide student', 'During his/her stay in the school, his/her conduct and character have been found to be <strong class="uppercase italic px-2">Excellent / Good / Satisfactory</strong>.', 'He/She has not taken part in any activity subversive of school discipline.'],
    ['Study Certificate', 'is currently a bonafide student', 'He/She is pursuing his/her studies diligently.', 'This certificate is issued for educational reference purposes.'],
    $base
);
$study = str_replace('name="certificate_type" value="Character"', 'name="certificate_type" value="Study"', $study);
file_put_contents('c:/xampp/htdocs/shalahub/office-executive/certificates/study.php', $study);

$scholarship = str_replace(
    ['Character Certificate', 'has been a bonafide student of this school from year', 'He/She has passed / is studying in Class', 'During his/her stay in the school, his/her conduct and character have been found to be <strong class="uppercase italic px-2">Excellent / Good / Satisfactory</strong>.', 'He/She has not taken part in any activity subversive of school discipline.'],
    ['Scholarship Certificate', 'is a highly meritorious student of this school enrolled in the academic year', 'He/She is currently studying in Class', 'He/She has been awarded the <strong class="uppercase italic px-2 border-b border-gray-400">Merit Scholarship</strong> for outstanding academic performance.', 'This certificate is issued to verify his/her eligibility for scholarship programs.'],
    $base
);
$scholarship = str_replace('name="certificate_type" value="Character"', 'name="certificate_type" value="Scholarship"', $scholarship);
file_put_contents('c:/xampp/htdocs/shalahub/office-executive/certificates/scholarship.php', $scholarship);

$participation = str_replace(
    ['Character Certificate', 'has been a bonafide student of this school from year <span class="font-bold border-b border-gray-400 px-4">________</span> to <span class="font-bold border-b border-gray-400 px-4"><?php echo date(\'Y\'); ?></span>.', 'He/She has passed / is studying in Class', 'During his/her stay in the school, his/her conduct and character have been found to be <strong class="uppercase italic px-2">Excellent / Good / Satisfactory</strong>.', 'He/She has not taken part in any activity subversive of school discipline.'],
    ['Participation Certificate', 'is an active student of this institution.', 'He/She is in Class', 'This is to certify that he/she has actively participated in the <strong class="uppercase italic px-2 border-b border-gray-400">Annual Sports / Cultural Event</strong> held during the academic year.', 'We appreciate his/her enthusiasm and dedication to extracurricular activities.'],
    $base
);
$participation = str_replace('name="certificate_type" value="Character"', 'name="certificate_type" value="Participation"', $participation);
file_put_contents('c:/xampp/htdocs/shalahub/office-executive/certificates/participation.php', $participation);

echo "Certificates created.";
