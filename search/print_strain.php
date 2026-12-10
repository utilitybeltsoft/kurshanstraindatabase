<?php include_once('../classes/session.php');?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
    <title><?php echo AppSettings::labName(); ?> Strain Database</title>

    <link rel="stylesheet" type="text/css" href="../css/kurshan.css"/>
    <script src="/js/jquery.min.js"></script>
    <script src="/js/bootstrap/js/bootstrap.min.js"></script>
    <script src="../js/common-functions.js"></script>


    <style>
      body {
        font-size: 12px !important;
      }

      .print-value {
        white-space: pre-wrap;
      }
    </style>

  </head>
  <body class="bg-light">
    <div class="container-fluid">
      <div class="py-5 text-center">
        <img class="d-block mx-auto mb-4" alt="" width="144" height="144" src="/images/peri-logo.jpg">
        <h2><?php echo AppSettings::labName(); ?> Strain Database</h2>
      </div>
      
      <?php
        require_once("../classes/classes_search_output.php");

        $strainFields = PrintOutputClass::decodeFields($_GET['output'] ?? null);

        echo "<table class='table table-striped table-hover table-bordered'>";
        foreach ($strainFields as $label => $value) {
          echo "<tr class='table-primary'>";
            echo "<td>" . h($label) . "</td>";
            echo "<td class='print-value'>" . h($value) . "</td>";
          echo "</tr>";
        }
        echo "</table>";

      ?>
    </div>
  </body>
</html>
