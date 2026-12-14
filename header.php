<?php
$u=current_user();
$role=$u['role']??'';
$base='/dental_clinic/';
$nav=[];
if($role==='patient') $nav=[['Dashboard','patient/dashboard.php','⌂'],['Book Appointment','patient/book_appointment.php','＋'],['My Appointments','patient/my_appointments.php','◷'],['My Sessions','patient/my_sessions.php','▦'],['My Profile','patient/profile.php','♙']];
elseif($role==='doctor') $nav=[['Dashboard','doctor/dashboard.php','⌂'],['Availability','doctor/availability.php','◷'],['Appointments','doctor/appointments.php','▣'],['Patients','doctor/patients.php','♙']];
elseif($role==='admin') $nav=[['Dashboard','admin/dashboard.php','⌂'],['Manage Users','admin/users.php','♙'],['Manage Services','admin/treatments.php','✚']];
$current=str_replace('\\','/',$_SERVER['PHP_SELF']??'');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= isset($page_title)?e($page_title).' | ':'' ?>Good Smile Clinic</title><link rel="stylesheet" href="/dental_clinic/assets/css/style.css"></head><body>
<?php if($u): ?>
<div class="app-shell"><aside class="sidebar"><a class="brand" href="/dental_clinic/index.php"><img class="brand-logo" src="/dental_clinic/assets/images/logo.webp" alt="Good Smile tooth logo"><span>Good Smile<small>Dental Clinic</small></span></a><div class="side-label">WORKSPACE</div><nav class="side-nav"><?php foreach($nav as $item): $active=str_ends_with($current,'/'.basename($item[1])); ?><a class="side-link <?=$active?'active':''?>" href="/dental_clinic/<?=e($item[1])?>"><span class="side-icon"><?=e($item[2])?></span><?=e($item[0])?></a><?php endforeach; ?></nav><div class="sidebar-bottom"><a class="side-link" href="/dental_clinic/index.php"><span class="side-icon">⌂</span>Home page</a><a class="side-link" href="/dental_clinic/auth/logout.php"><span class="side-icon">↪</span>Logout</a></div></aside>
<div class="app-main"><header class="app-topbar"><div><span class="topbar-caption">GOOD SMILE / <?=strtoupper(e($role))?></span><h2><?=e($page_title??'Dashboard')?></h2></div><div class="user-chip"><span class="avatar"><?=e(strtoupper(substr($u['name'],0,1)))?></span><span><b><?=e($u['name'])?></b><small><?=ucfirst(e($role))?></small></span></div></header><main class="container app-container"><?php show_flash(); ?>
<?php else: ?>
<header class="topbar public-topbar"><a class="brand public-brand" href="/dental_clinic/index.php"><img class="brand-logo" src="/dental_clinic/assets/images/logo.webp" alt="Good Smile tooth logo"><span>Good Smile <small>Dental Clinic</small></span></a><?php if(empty($is_home)): ?><nav><a href="/dental_clinic/index.php">Home</a><a href="/dental_clinic/auth/login.php">Login</a><a class="navbtn" href="/dental_clinic/auth/register.php">Create account</a></nav><?php endif; ?><?php if(!empty($is_home)): ?><nav><a href="/dental_clinic/auth/login.php">Sign In</a></nav><?php endif; ?></header><main class="container<?=!empty($is_home)?' home-container':''?>"><?php show_flash(); ?>
<?php endif; ?>
