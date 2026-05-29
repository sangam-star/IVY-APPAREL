<?php
session_name('PHPSESSID');
session_start();
$_SESSION['_end_session'] = time();
