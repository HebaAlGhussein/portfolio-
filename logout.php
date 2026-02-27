<?php
require_once "includes/init.php";

logout();
header(header: "Location: login.php");
exit;