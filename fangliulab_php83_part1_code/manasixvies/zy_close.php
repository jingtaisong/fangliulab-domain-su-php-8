<?php
if(isset($conn) && $conn instanceof mysqli){ try { mysqli_close($conn); } catch (\Throwable $e) {} }
?>