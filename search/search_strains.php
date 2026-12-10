<?php include_once('../classes/session.php');?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <title><?php echo AppSettings::labName(); ?> Strain Database</title>
   	<meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" type="text/css" href="../css/kurshan.css"/>
    <script src="/js/jquery.min.js"></script>
    <script src="/js/bootstrap/js/bootstrap.min.js"></script>
    <script src="/js/selectize.js"></script>
    <script src="/js/common-functions.js"></script>
    <script src="/js/bootstrap-datepicker.min.js"></script>
    <script src="/js/search-javascript.js"></script>

    <style>
      .search-options {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem .5rem;
        margin-bottom: .25rem;
        font-size: .875rem;
      }

      .search-options label {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
      }
    </style>

    <script>
      var strainNameBtnState = "empty";

      $( document ).ready(function()
      {
        $('#select-trueStrains').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          onChange: function(value) {
            if (value != "" ) {
              strainNameBtnState = "filled";
            } else {
              strainNameBtnState = "empty";
            }
            allStrainsButtonUpdate(false);
          },
          dropdownParent: 'body'
        });

        $('#select-parentStrains').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        // watches dropdowns to see what's selected; if it’s two or more items, then enable the corresponding OR buttons
        $('#select-parentStrains').on("change", function(event) {
          orAndButtonSetup(event);
        });

        $('#select-contributors').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-author').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-editor').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-gene').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-gene').on("change", function(event) {
          orAndButtonSetup(event);
      	});

        $('#select-balancers').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-balancers').on("change", function(event) {
          orAndButtonSetup(event);
        });

        $('#select-allele').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-allele').on("change", function(event) {
          orAndButtonSetup(event);
        });

        $('#select-transgene').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-transgene').on("change", function(event) {
          orAndButtonSetup(event);
        });

        $('#select-coinjection_markers').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-plasmid').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        // $('#select-plasmid').on("change", function(event) {
        //   orAndButtonSetup(event);
        // });

        $('#select-freezer').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('#select-nitrogen').selectize({
          create: false,
          sortField: {
            field: 'text',
            direction: 'asc'
          },
          dropdownParent: 'body'
        });

        $('.input-daterange').datepicker({
             format: "mm/dd/yyyy",
             startView: "year",
             //minViewMode: "months"
        });

        if($("#all-strains").is(":checked")) {
            allStrainsButtonUpdate(true);
        } else {
            allStrainsButtonUpdate(false);
        }

        disableORbuttons();
        cancelButton();

      });
    </script>
  </head>
  <body class="bg-light">
  	<div class="container">
      <div class="py-5 text-center">
        <img class="d-block mx-auto mb-4" alt="" width="144" height="144" src="/images/peri-logo.jpg">
        <h2><?php echo AppSettings::labName(); ?> Strain Database</h2>
        <p class="lead">Search Strains</p>
      </div>
      <form action="submit_strains_search.php" method="post">

        <div class='row'>
          <div class="col-md-3 mb-3">
<!-- strains -->
            <?php
              require_once("../classes/classes_load_elements.php");
              $theTrueStrainListing = new LoadTrueStrains();
              $isMultiple = false;
              $theTrueStrainListing->buildSelectTable($isMultiple);
            ?>
          </div>
        </div>

        <div class="row align-items-end">
<!-- alleles and genes -->
          <div class="col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id='alleleName_chkboxID' checked name="alleleName_chkbox_htmlName">OR search</label>
              <label><input type="checkbox" id='alleleRestrict_chkboxID' name="alleleRestrict_chkboxID_chkbox_htmlName">just these alleles?</label>
            </div>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theAlleleListing = new LoadAllele();
              $isMultiple = true;
              $theAlleleListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id='geneName_chkboxID' checked name="geneName_chkbox_htmlName" >OR search</label>
            </div>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theGeneListing = new LoadGene();
              $isMultiple = true;
              $theGeneListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id='balancerName_chkboxID' checked name="balancerName_chkbox_htmlName" >OR search</label>
            </div>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theBalancerListing = new LoadBalancer();
              $isMultiple = true;
              $theBalancerListing->buildSelectTable($isMultiple);
            ?>
          </div>

        </div>

        <!-- everything transgene -->
        <div class="row align-items-end">
          <div class="col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id='transgeneName_chkboxID' checked name="transgeneName_chkbox_htmlName">OR search</label>
              <label><input type="checkbox" id='transgeneRestrict_chkboxID' name="transgeneRestrict_chkboxID_chkbox_htmlName">just these transgenes?</label>
            </div>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theTransGeneListing = new LoadTransGene();
              $isMultiple = true;
              $theTransGeneListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <label for="select-coinjection_markers" class="visually-hidden">Coinjection marker</label>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theCoInjectionMarkerListing = new LoadCoInjectionMarker();
              $isMultiple = false;
              $theCoInjectionMarkerListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <?php
              require_once("../classes/classes_load_elements.php");
              $thePlasmidListing = new LoadPlasmid();
              $isMultiple = false;
              $thePlasmidListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <label for="chromosomeOnTransGenesID" class="visually-hidden">Chromosome on transgenes</label>
            <?php
              echo "<select id='chromosomeOnTransGenesID' class='form-select' name='chromosomeTransGenes_htmlName'>";
              echo "<option value=''>Transgene chromosome…</option>";
              $theChromosomeArray = array("I", "II", "III", "IV", "V", "X");
              foreach ($theChromosomeArray as $theChromosome) {
                echo "<option value=$theChromosome>$theChromosome</option>";
              }
              echo "</select>";
            ?>
          </div>

        </div>

<!-- comments/parent strains -->
        <div class="row align-items-end">
          <div class="col-md-6 mb-3">
            <div class="search-options">
              <label><input type="checkbox" name="strainsOnly_chkbox_htmlName">limit comments search to strain comments</label>
              <label><input type="checkbox" name="commentsPhraseSearch_chkbox_htmlName">search as a phrase</label>
              <label><input type="checkbox" name="commentsANDeverythingelse_chkbox_htmlName">AND with the others</label>
            </div>
            <textarea id="commentID" class="form-control" rows="2" name="comment_htmlName" title="strainSpecificComments" placeholder="Comments" aria-label="Comments"></textarea>
          </div>

          <div class="col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id='parentStrainName_chkboxID' checked name="parent_chkbox_htmlName">OR search</label>
            </div>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theParentStrainListing = new LoadParentStrains();
              $isMultiple = true;
              $theParentStrainListing->buildSelectTable($isMultiple);
            ?>
          </div>

        </div>

        <div class='row'>
<!-- everything person related -->
          <div class="col-md-3 mb-3">
            <?php
              require_once("../classes/classes_load_elements.php");
              $theContributorListing = new LoadContributor();
              $isMultiple = false;
              $theContributorListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <?php
              $theContributorListing = new LoadAuthors();
              $isMultiple = false;
              $theContributorListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <?php
              $theContributorListing = new LoadEditors();
              $isMultiple = false;
              $theContributorListing->buildSelectTable($isMultiple);
            ?>
          </div>
        </div>

        <div class="row align-items-end">
<!-- freezer stuff -->
          <div class="col-md-3 mb-3">
            <label for="dateFrozenID" class="form-label small mb-1">Dates frozen</label>
            <div class="input-group input-daterange">
              <input type="text" id="dateFrozenID" name="dateFrozenBeginning_htmlName" class="form-control" aria-label="Dates frozen from">
              <span class="input-group-text">to</span>
              <input type="text" class="form-control" name="dateFrozenEnding_htmlName" aria-label="Dates frozen to">
            </div>
          </div>

          <div class="col-md-3 mb-3">
            <label for="select-freezer" class="visually-hidden">Freezer</label>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theFreezerListing = new LoadFreezer();
              $isMultiple = false;
              $theFreezerListing->buildSelectTable($isMultiple);
            ?>
          </div>

          <div class="col-md-3 mb-3">
            <label for="select-nitrogen" class="visually-hidden">Nitrogen</label>
            <?php
              require_once("../classes/classes_load_elements.php");
              $theNitrogenListing = new LoadNitrogen();
              $isMultiple = false;
              $theNitrogenListing->buildSelectTable($isMultiple);
            ?>
          </div>

        </div>

        <div class="row justify-content-end align-items-end">
          <div class="col-6 col-md-2 mb-3">
            <button type="button" id="cancel" class="btn btn-outline-secondary w-100">Cancel</button>
          </div>
          <div class="col-6 col-md-3 mb-3">
            <div class="search-options">
              <label><input type="checkbox" id="all-strains" name="allStrains_chkbox_htmlName">return all strains</label>
            </div>
            <input type="submit" name="submit_htmlName" id="submit_btn_id" class="btn btn-primary w-100" value="Perform Search">
          </div>
        </div>
      </form>
    </div>

    <script>
      $( document ).ready(function() {
        var check;
        $("#all-strains").on("click", function(){
            check = $("#all-strains").is(":checked");
            if(check) {
                allStrainsButtonUpdate(true);
            } else {
                allStrainsButtonUpdate(false);
            }
        });


      });
    </script>
  </body>
