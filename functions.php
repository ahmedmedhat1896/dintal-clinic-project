<?php
if(session_status()===PHP_SESSION_NONE){ session_start(); }
date_default_timezone_set('Africa/Cairo');
function e($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function redirect($url){ header('Location: '.$url); exit; }
function flash($msg,$type='success'){ $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }
function show_flash(){ if(!empty($_SESSION['flash'])){ $f=$_SESSION['flash']; echo '<div class="alert '.e($f['type']).'">'.e($f['msg']).'</div>'; unset($_SESSION['flash']); } }
function notify_user($conn,$userId,$message){ $s=$conn->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)'); $s->execute([$userId,$message]); }
function current_user(){ return $_SESSION['user']??null; }
function require_login(){ if(!current_user()) redirect('/dental_clinic/auth/login.php'); }
function require_role($role){ require_login(); if(current_user()['role']!==$role){ http_response_code(403); exit('Access denied'); } }
function patient_id($conn){ $s=$conn->prepare('SELECT id FROM patients WHERE user_id=?'); $s->execute([current_user()['id']]); return (int)$s->fetchColumn(); }
function doctor_id($conn){ $s=$conn->prepare('SELECT id FROM doctors WHERE user_id=?'); $s->execute([current_user()['id']]); return (int)$s->fetchColumn(); }
function slot_is_free($conn,$doctorId,$dateTime,$duration){
  $start=new DateTime($dateTime); $end=(clone $start)->modify('+'.(int)$duration.' minutes');
  $day=(int)$start->format('w'); $a=$conn->prepare('SELECT start_time,end_time FROM doctor_availability WHERE doctor_id=? AND day_of_week=? AND is_available=1'); $a->execute([$doctorId,$day]); $av=$a->fetch();
  if(!$av || $start->format('H:i:s')<$av['start_time'] || $end->format('H:i:s')>$av['end_time']) return false;
  $q=$conn->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status IN ('pending','confirmed') AND appointment_date < ? AND DATE_ADD(appointment_date, INTERVAL ? MINUTE) > ?");
  $q->execute([$doctorId,$end->format('Y-m-d H:i:s'),(int)$duration,$start->format('Y-m-d H:i:s')]); return (int)$q->fetchColumn()===0;
}
function available_slots($conn,$doctorId,$date,$duration){
  $day=(int)(new DateTime($date))->format('w'); $q=$conn->prepare('SELECT start_time,end_time FROM doctor_availability WHERE doctor_id=? AND day_of_week=? AND is_available=1'); $q->execute([$doctorId,$day]); $av=$q->fetch(); if(!$av)return [];
  $start=new DateTime($date.' '.$av['start_time']); $end=new DateTime($date.' '.$av['end_time']); $slots=[];
  while((clone $start)->modify('+'.(int)$duration.' minutes') <= $end){ $v=$start->format('Y-m-d H:i:s'); if($start>new DateTime() && slot_is_free($conn,$doctorId,$v,$duration))$slots[]=$start->format('H:i'); $start->modify('+30 minutes'); }
  return $slots;
}
