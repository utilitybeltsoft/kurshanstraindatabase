<?php include_once('../classes/session.php');?>
<!DOCTYPE html>
<html>
<head>
	<title><?php echo AppSettings::labName(); ?> Database</title>
	<meta charset="utf-8">

	<link rel="stylesheet" type="text/css" href="../css/kurshan.css"/>
	<script src="/js/jquery.min.js"></script>
	<script src="/js/bootstrap/js/bootstrap.min.js"></script>
	<script src="/js/start-javascript.js?v=<?php echo filemtime(__DIR__ . '/../js/start-javascript.js'); ?>"></script>

	<style>
		h6 {
			margin-bottom:-10px;
		}
	</style>

	<script>
      $( document ).ready(function()
      {
        handleStrainButtons();
      });
    </script>

 </head>
 <body class="bg-light">
 	<div class="container">
		<div class="py-5 text-center">
			<button type="button" class="d-block mx-auto mb-4 p-0 border-0 bg-transparent focus-ring"
			        data-bs-toggle="modal" data-bs-target="#version-dialog" aria-haspopup="dialog"
			        aria-label="Show application version" title="Show application version">
				<img class="d-block" alt="" width="144" height="144" src="/images/peri-logo.jpg">
			</button>
      <h2><?php echo AppSettings::labName(); ?> Strain Database</h2>
      <p class="lead">Home</p>
    </div>

	<div class="modal fade" id="version-dialog" tabindex="-1" aria-labelledby="version-title" aria-hidden="true">
		<div class="modal-dialog modal-sm modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-body text-center p-4">
					<p class="text-body-secondary mb-1"><?php echo AppSettings::labName(); ?> Strain Database</p>
					<h2 class="h4 mb-3" id="version-title">Version <?php echo AppSettings::VERSION; ?></h2>
					<button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<div class="container">
		
		<form class="needs-validation" action="" method="post">
			<?php echo csrfInput(); ?>

			<div class="row">
				<div class="col-md-2 mb-3">
					<h6>main stuff</h6>
				</div>
			</div>

			<div class="row">

				<div class="col-md-2 mb-3">
					<input type="submit" name='newStrain_htmlName' class="btn btn-primary btn-block form-control" value="Add Strain" formaction="../strains/edit_strain.php" alt="Add Strain"/>
				</div>

				<div class="col-md-2 mb-3">
					<input type="submit" name='newPlasmid_htmlName' class="btn btn-primary btn-block" formaction="../plasmids/edit_plasmid.php"value="Add Plasmid" alt="Add Plasmid"/>
				</div>

			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<h6>foundational stuff</h6>
				</div>
			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<input type="submit" name='newGene_htmlName' class="btn btn-primary btn-block form-control" formaction="../genes/edit_gene.php" value="Add Gene" alt="Gene"/>
				</div>

				<div class="col-md-2 mb-3">
					<input type="submit" name='newAllele_htmlName' class="btn btn-primary btn-block form-control" formaction="../alleles/edit_allele.php" value="Add Allele" alt="Add Allele"/>
				</div>

				<div class="col-md-2 mb-3">
					<input type="submit" name='newTransgene_htmlName' class="btn btn-primary btn-block form-control" formaction="../transgenes/edit_transgene.php" value="Add Transgene" alt="Add Transgene"/>
				</div>

				<div class="col-md-2 mb-3">
					<input type="submit" name='newBalancer_htmlName' class="btn btn-primary btn-block form-control" formaction="../balancers/edit_balancer.php" value="Add Balancer" alt="Add Balancer"/>
				</div>
			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<h6>more stuff</h6>
				</div>
			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<input type="submit" name='newContributor_htmlName' class="btn btn-primary btn-block" formaction="../single-element/edit_singleElement.php" value="Add Contributor" alt="Add Contributor"/>
				</div>
				<div class="col-md-3 mb-3">
					<input type="submit" name='newCoInjection_htmlName' class="btn btn-primary btn-block" formaction="../single-element/edit_singleElement.php" value="Add Co-injection Marker" alt="Add CoInjection Marker"/>
				</div>
				<div class="col-md-2 mb-3" style="margin-left:-70px">
					<input type="submit" name='newAntibioticResistance_htmlName' class="btn btn-primary btn-block" formaction="../single-element/edit_singleElement.php" value="Add Antibiotic" alt="Add Antibiotic"/>
				</div>
				<div class="col-md-2 mb-3" style="margin-left:-20px">
					<input type="submit" name='newFluoro_htmlName'class="btn btn-primary btn-block" formaction="../single-element/edit_singleElement.php" value="Add Fluor/Tag" alt="Add Fluor/Tag"/>
				</div>
				<div class="col-md-2 mb-3" style="margin-left:-20px">
					<input type="submit" name='newHighValueStrain_htmlName'class="btn btn-primary btn-block" formaction="../single-element/edit_singleElement.php" value="Add High-Value Strain Reason" alt="Add High-Value Strain Reason"/>
				</div>
			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<h6>search</h6>
				</div>
			</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<input type="submit" name='search_htmlName' class="btn btn-primary btn-block" formaction="../search/search_strains.php" value="Search Strains" alt="Search Strains"/>
				</div>
				<div class="col-md-2 mb-3">
					<input type="submit" name='searchPlasmids_htmlName' class="btn btn-primary btn-block" formaction="../search/search_plasmids.php" value="Search Plasmids" alt="Search Plasmids"/>
				</div>
			</div>
			<?php
				//this field will show only for users designated as editors
				require_once('../classes/classes_database.php');

				$userObject = new User("","","","local"); // we don’t need to assign any variables here; we just need it to query the database author table
				if ($userObject->IsCurrentUserAnEditor()) {
					echo "<div class='row'>";
						echo "<div class='col-md-2 mb-3'>";
							echo "<h6>edit</h6>";
						echo "</div>";
					echo "</div>";

					echo "<div class='row'>";
						echo "<div class='col-md-2 mb-3'>";
							echo "<input type='submit' name='edit_htmlName' class='form-control btn btn-primary btn-block' formaction='lister.php' value='Edit Entries' alt='Edit Entries'/>";
						echo "</div>";
					if (AppSettings::instanceKey() === 'peri') {
						require_once(__DIR__ . '/../classes/registration_access.php');
						if (registrationAddressAllowed($_SERVER['REMOTE_ADDR'] ?? '')) {
							echo "<div class='col-md-3 mb-3'><a class='btn btn-primary btn-block' href='issue_password_reset.php'>Reset a Password</a></div>";
						}
					}

					echo "</div>";
				}
			?>

			<div class='row'>
				<div class='col-md-2 mb-3'>
					<h6>info</h6>
				</div>
			</div>
			<div class="row">
				<div class="col-md-12 mb-3">
					<a href="https://docs.google.com/document/d/1ZBut7wuuBaXX04ZlGjBbkNaCX2NC52ET2ygkas7xqxQ/edit?usp=sharing" target="_blank" rel="noopener noreferrer">Worm Nomenclature</a>
				</div>
			</div>
			<div class="row">
				<div class="col-md-12 mb-3">
					<a href="https://kurshanlabdatabase.org/kurshanlab_strain_database_user_guide_5th_edition.pdf" target="_blank" rel="noopener noreferrer">User guide for this program</a>
				</div>
			</div>
			<!-- 1 of 3 thawed (last vialed) strains -->

			<div class="row">
				<div class="col-md-12 mb-3">
					<?php
						$theSelectString = "SELECT strain_table.strain_id FROM strain_table WHERE strain_table.isLastVial_col = ? ORDER BY strain_table.dateThawed_col asc";

						$searchDatabase = new Peri_Database();

						$preparedSQLQuery_prop = $searchDatabase->sqlPrepare($theSelectString);
						$theQueryArray = [1]; // this is the ? above. If it’s 1, it’s true
						$preparedSQLQuery_prop->execute($theQueryArray);
						$theSearchResult = $preparedSQLQuery_prop->fetchAll(PDO::FETCH_ASSOC);
						if (count($theSearchResult) > 0 ) {

							echo "<label>thawed strains <span class='text-danger'>needing to be refrozen</span></label>";
							echo "<table class='table table-striped table-hover table-bordered twelvepoints' id='thawed-table'>";
								echo "<th class='font-weight-bold'>strain name</th>";
								echo "<th class='font-weight-bold'>date thawed</th>";
								echo "<th class='font-weight-bold'>thawed by</th>";

								require_once("../classes/classes_load_elements.php");
								$theStrainClass = new LoadParentStrains();

								foreach ($theSearchResult as $theStrainID) {

									// BUGfixed, was missing row entry, 2024_02_13
									echo "<tr>";

									$theStrainArray = $theStrainClass->returnSpecificRecord($theStrainID['strain_id']);
									$theStrainName = htmlspecialchars($theStrainArray['strainName_col'],ENT_QUOTES);
									echo "<td>$theStrainName</td>";

									$dateThawed = "";
									if (isset($theStrainArray['dateThawed_col']) && $theStrainArray['dateThawed_col'] != "") {
										$dateThawed = htmlspecialchars($theStrainArray['dateThawed_col'],ENT_QUOTES);
									}
									echo "<td>$dateThawed</td>";

									// this needs to do a lookup
									$theContributorObject = new LoadContributor();
									$theContributorString = "";
									$theActualContributor = $theStrainArray['lastVialContributor_fk'];

									if ((isset($theActualContributor)) && ($theActualContributor != 0) && ($theActualContributor != NULL) ) {
										$theContributorArray = $theContributorObject->returnSpecificRecord($theActualContributor);
										$theContributorString = htmlspecialchars($theContributorArray['contributorName_col'],ENT_QUOTES);
									}
									echo "<td>$theContributorString</td>";

									echo "</tr>";

								}
							echo "</table>";
							
						} else {
							echo "<label>there are no thawed strains</label>";
						}
					?>
				</div>
			</div>

			<?php
					
				//my strains waiting to be handed off
				echo "<div class='row'>";
					echo "<div class='col-md-12 mb-3'>";

						$theSelectString = "SELECT strain_id 
FROM (
    SELECT strain_id, strainName_col
    FROM strain_table 
    WHERE dateHandedOff_col IS NULL AND isLastVial_col = ? AND lastVialContributor_fk = ?
    
    UNION 
    
    SELECT strain_id, strainName_col
    FROM strain_table 
    WHERE dateHandedOff_col IS NULL AND author_fk = ? AND isLastVial_col = ?
) AS combined_results
ORDER BY strainName_col ASC;";

						require_once("../classes/classes_load_elements.php");
						$currentAuthor = new LoadAuthors();
						$currentUser = $_SESSION['user'];
						//$currentUser = 5;
						$currentAuthorRecord = $currentAuthor->returnSpecificRecord($currentUser);
						$currentContributor = $currentAuthorRecord['contributor_fk'];
						//$currentContributor = 1;

						$searchDatabase = new Peri_Database();

						$preparedSQLQuery_prop = $searchDatabase->sqlPrepare($theSelectString);
						
						//error_log("start");
						// Start output buffering
						//ob_start();
						// Print the session array
						//print_r($currentAuthorRecord);
						// Capture the output
						//$sessionContents = ob_get_clean();
						// Log it to the PHP error log
						//error_log("in start, session is " . $sessionContents);

						$theQueryArray = [true,$currentContributor,$currentUser,false];
						$preparedSQLQuery_prop->execute($theQueryArray); // we show only those not handed off strains created by the current user (or the last vial contributor)

						$theSearchResult = $preparedSQLQuery_prop->fetchAll(PDO::FETCH_ASSOC);

						if (!empty($theSearchResult)) {
							echo "<label>my strains waiting to be handed off</label>";
							echo "<table class='table table-striped table-hover table-bordered twelvepoints' id='handoff-table'>";
								echo "<th class='font-weight-bold'>strain name</th>";

								$userObject = new User("","","","local"); // we don’t need to assign any variables here; we just need it to query the database author table
								if ($userObject->IsCurrentUserAnEditor()) {
									echo "<th class='font-weight-bold'>hand off to me</th>";
								} else {
									echo "<th class='font-weight-bold'>hand off to the strain manager</th>";
								}
								

								require_once("../classes/classes_load_elements.php");
								$theStrainClass = new LoadParentStrains();

								$theRowNumber = 1; // starting with 1, not 0

								foreach ($theSearchResult as $theStrainID) {

									// we track row numbers so we know which one to delete when handed off
									echo "<tr id='" . h($theRowNumber) . "'>";


									$theStrainArray = $theStrainClass->returnSpecificRecord($theStrainID['strain_id']);
									$theStrainName = $theStrainArray['strainName_col'];
									$theStrainIDValue = $theStrainID['strain_id'];
									echo "<td>" . h($theStrainName) . "</td>";

									echo "<td>";
                  					$theButtonID = "handoff-button-row-" . $theRowNumber . "-strainid-" . $theStrainIDValue . "-strain_name-" . $theStrainName;
                  					// class "download" is used to identify the button
                  					// we use a class because there are multiple buttons on this page
                  					echo "<button type='button' id='" . h($theButtonID) . "' class='btn btn-outline-info btn-sm handoff'>handoff</button>";
									echo "</td>";

									echo "</tr>";
									$theRowNumber = $theRowNumber + 1;

								}
							echo "</table>";
							
						} else {
							echo "<label>there are no strains waiting to be handed off</label>";
						}
					?>
				</div>
			</div>


			<!-- 1 of 3, for regular users, handed off strains waiting to be processed further -->
			<div class="row">
				<div class="col-md-12 mb-3">
					<?php
						$userObject = new User("","","","local"); // we don’t need to assign any variables here; we just need it to query the database author table
						if ($userObject->IsCurrentUserAnEditor()) {
							// we had no choice but to hard code is null, binding a null value does not work
							
							// EXCLUDE MOVED STRAINS

							$theSelectString = "SELECT strain_table.strain_id FROM strain_table WHERE strain_table.dateHandedOff_col IS NOT NULL AND strain_table.dateMoved_col IS NULL ORDER BY strain_table.dateFrozen_col asc,strain_table.dateSurvived_col asc";

							$searchDatabase = new Peri_Database();

							$preparedSQLQuery_prop = $searchDatabase->sqlPrepare($theSelectString);
							$preparedSQLQuery_prop->execute();
							$theSearchResult = $preparedSQLQuery_prop->fetchAll(PDO::FETCH_ASSOC);

							if (count($theSearchResult) > 0 ) {

								echo "<label>handed off strains waiting to be processed further</label>";
								echo "<table class='table table-striped table-hover table-bordered twelvepoints' id='processstrains-table'>";
									echo "<th class='font-weight-bold'>strain name</th>";
									echo "<th class='font-weight-bold'>return to strain owner</th>";
									echo "<th class='font-weight-bold'>frozen?</th>";
									echo "<th class='font-weight-bold'>survived?</th>";
									echo "<th class='font-weight-bold'>if high-value, why?</th>";
									echo "<th class='font-weight-bold'>move to final destination</th>";

									require_once("../classes/classes_load_elements.php");
									$theStrainClass = new LoadParentStrains();

									$theRowNumber = 1; // starting with 1, not 0

									foreach ($theSearchResult as $theStrainID) {

										// we track row numbers so we know which one to delete when handed off
										echo "<tr id='" . h($theRowNumber) . "'>";

										$theStrainArray = $theStrainClass->returnSpecificRecord($theStrainID['strain_id']);
										$theStrainName = $theStrainArray['strainName_col'];
										$theStrainID = $theStrainArray['strain_id'];
										if ($theStrainArray['dateFrozen_col'] != null) {
											$theFrozenDate = $theStrainArray['dateFrozen_col'];
										} else {
											$theFrozenDate = "";
										}
										if ($theStrainArray['dateSurvived_col'] != null) {
											$theSurvivalDate = $theStrainArray['dateSurvived_col'];
										} else {
											$theSurvivalDate = "";
										}
										
										echo "<td>" . h($theStrainName) . "</td>";

										echo "<td>";
										// i am here

											$sendBackButtonID = "sendback-button-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;
	                  	echo "<button type='button' id='" . h($sendBackButtonID) . "' class='btn btn-outline-info btn-sm sendback'>send back</button>";
											
										echo "</td>";

										echo "<td>";
											$theFrozenState = ($theFrozenDate != null);
            					$frozenButtonID = "frozen-button-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;
            					$frozenDateID = "frozen-date-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;
            					$theSurvivalState = ($theSurvivalDate != null);
											$survivalButtonID = "survival-button-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;
											$survivalDateID = "survival-date-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;

											$theFrozenButtonState = "";
											$theSurvivalButtonEnabledState = "";
											$theMoveButtonEnabledState = "";

							        if ($theFrozenState == false) {
							           $theSurvivalButtonEnabledState = "disabled";
							           $theMoveButtonEnabledState = "disabled";
							        }
							        if ($theSurvivalState) {
							            $theFrozenButtonState = "disabled";
							        } else {
							           	$theMoveButtonEnabledState = "disabled";
							        }

            					// we use a class because there are multiple buttons on this page
											echo "<div class='form-check'>";
											  echo "<div class='custom-control custom-checkbox'>";
											    if ($theFrozenState) {
											      echo "<input type='checkbox' class='form-check-input frozen' checked $theFrozenButtonState id='" . h($frozenButtonID) . "'>";
											    } else {
											      echo "<input type='checkbox' class='form-check-input frozen' $theFrozenButtonState id='" . h($frozenButtonID) . "'>";
											    }
											    echo "<label class='form-check-label' for='" . h($frozenButtonID) . "'>Frozen?</label>";
											  echo "</div>";
											echo "</div>";
											echo "<span id='" . h($frozenDateID) . "'>" . h($theFrozenDate) . "</span>"; 

										echo "</td>";

										echo "<td>";
											echo "<div class='form-check'>";
			                  					echo "<div class='custom-control custom-checkbox'>";
			                  						if ($theSurvivalState) {
			                  							echo "<input type='checkbox' class='form-check-input survival' $theSurvivalButtonEnabledState checked id='" . h($survivalButtonID) . "'>";
			                  						} else {
			                  							echo "<input type='checkbox' class='form-check-input survival' $theSurvivalButtonEnabledState id='" . h($survivalButtonID) . "'>";
			                  						}
													echo "<label class='form-check-label' for='customCheck1'>Survived?</label>";
												echo "</div>";
											echo "</div>";
											echo "<span id='" . h($survivalDateID) . "'>" . h($theSurvivalDate) . "</span>"; 
										echo "</td>";

										$theHighValueArray = new LoadHighValueStrain();
										if(isset($theStrainArray['high_value_reason_fk'])) {
											$theHighValueReasonArray = $theHighValueArray->returnSpecificRecord($theStrainArray['high_value_reason_fk']);
											$theHighValueReason = $theHighValueReasonArray['strain_value'];
											echo "<td>" . h($theHighValueReason) . "</td>";
										} else {
											echo "<td></td>";
										}
										
										echo "<td>";
										$finalDestinationButtonID = "finaldestination-button-row-" . $theRowNumber . "-strainid-" . $theStrainID . "-strain_name-" . $theStrainName;
										echo "<button type='button' id='" . h($finalDestinationButtonID) . "' class='btn btn-outline-info btn-sm finaldestination' $theMoveButtonEnabledState>final move...</button>";
										echo "</td>";

										echo "</tr>";
										$theRowNumber = $theRowNumber + 1;

									}
								echo "</table>";
								
							} else {
								echo "<label>there are no strains waiting to be processed</label>";
							}
						}

					echo "</div>";
				echo "</div>";
				?>
			

			<!-- when we click a button on the screen, it assigns the OK button of this dialog its information (strain id, etc) -->
		    <dialog id="confirmation_dialog">
		        <h2>Confirmation</h2>
		        <p id="confirmation_string"></p>
		        <button id="cancel-button">Cancel</button>
		        <button id="ok-button">OK</button>
		    </dialog>

			

				<div class="row">
					<div class="col-md-12 mb-3">
						<label for="textarea_htmlName">what you have done so far</label>
						<?php
							require_once('../classes/logger.php');
						$theLogObject = new Logger();
							$theLogString = $theLogObject->returnLog();
							echo "<textarea id='textareaID' name='textarea_htmlName' class='md-textarea twelvepoints'  readonly style='width:100%; overflow-y:scroll' rows='16'>" . h($theLogString) . "</textarea>";
						?>
					</div>
				</div>

			<div class="row">
				<div class="col-md-2 mb-3">
					<label for="logout_htmlName">End the session</label>
					<input type="submit" name='logout_htmlName' class="btn btn-primary btn-block" formaction="logout.php" value="Logout" alt="Logout"/>
				</div>
			</div>

		</form>
	</div>
</body>
</html>
