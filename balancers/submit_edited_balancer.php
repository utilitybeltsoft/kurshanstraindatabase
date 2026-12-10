<?php

require_once(__DIR__ . '/../classes/session.php');
csrfValidateRequest();

$isBalancerBeingEdited = (bool)($_POST['originalBalancerEdited'] ?? false);
if ($isBalancerBeingEdited) {
  requireAdministrator();
}

$name = $_POST['balancerName_postvar'];
$chromosome1 = $_POST['chromosome1_postvar'];
$chromosome2 = $_POST['chromosome2_postvar'];
$comment = $_POST['comments_postvar'];

if ($isBalancerBeingEdited) {
  $nameChanged = $name !== $_POST['originalBalancerName_htmlName'];
  if (!$nameChanged
    && $chromosome1 === $_POST['orginalChromosome1_htmlName']
    && $chromosome2 === $_POST['orginalChromosome2_htmlName']
    && $comment === $_POST['originalComment_htmlName']) {
    ourheader('Location: ../start/start.php');
  }
}

require_once(__DIR__ . '/../classes/classes_gene_elements.php');
$balancer = new Balancer($name, $chromosome1, $chromosome2, htmlspecialchars($comment, ENT_QUOTES));

if ($isBalancerBeingEdited) {
  if (!$nameChanged || !$balancer->doesItAlreadyExist()) {
    $balancer->updateOurEntry($_POST['originalBalancerElementID_htmlName']);
  }
} elseif (!$balancer->doesItAlreadyExist()) {
  $balancer->insertOurEntry();
}

ourheader('Location: ../start/start.php');
