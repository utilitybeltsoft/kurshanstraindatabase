function specificDisables(checkBoxStateFrozen, checkBoxStateSurvival, frozenButtonID,survivalButtonID, moveButtonID) {
	if (checkBoxStateFrozen) {
        $('#' + survivalButtonID).prop('disabled', false);
        $('#' + moveButtonID).prop('disabled', false);
    } else {
        $('#' + survivalButtonID).prop('disabled', true);
        $('#' + moveButtonID).prop('disabled', true);
    }
    if (checkBoxStateSurvival) {
        $('#' + frozenButtonID).prop('disabled', true);
        $('#' + moveButtonID).prop('disabled', false);
    } else {
    	$('#' + frozenButtonID).prop('disabled', false);
        $('#' + moveButtonID).prop('disabled', true);
    }
}

async function setEnableStateOfCheckBoxes(whichProcess, theButtonID, strainID) {
    try {
        var frozenButtonID;
        var survivalButtonID;
        var moveButtonID;

        switch (whichProcess) {
            case "frozen":
                frozenButtonID = theButtonID;
                survivalButtonID = theButtonID.replace("frozen", "survival");
                moveButtonID = theButtonID.replace("frozen", "finaldestination");
                var checkBoxStateFrozen = (await returnCheckBoxValue("frozen", strainID)) !== "null";
        		var checkBoxStateSurvival = (await returnCheckBoxValue("survival", strainID)) !== "null";
                specificDisables(checkBoxStateFrozen, checkBoxStateSurvival, frozenButtonID, survivalButtonID, moveButtonID);
                break;
            case "survival":
                survivalButtonID = theButtonID;
                frozenButtonID = theButtonID.replace("survival", "frozen");
                moveButtonID = theButtonID.replace("survival", "finaldestination");
                var checkBoxStateFrozen = (await returnCheckBoxValue("frozen", strainID)) !== "null";
        		var checkBoxStateSurvival = (await returnCheckBoxValue("survival", strainID)) !== "null";
                specificDisables(checkBoxStateFrozen, checkBoxStateSurvival, frozenButtonID, survivalButtonID, moveButtonID)
                break;
        }
    } catch (error) {
        console.log("Error:", error);
    }
}

async function displayDate(whichProcess, theButtonID,strainID) {
	switch (whichProcess) {
        case "frozen":
            frozenDateID = theButtonID.replace("button", "date");
            frozenDate = await returnCheckBoxValue(whichProcess, strainID);
            if(frozenDate == "null") {
            	frozenDate = "";
            }
            $("#" + frozenDateID).html(frozenDate);
            break;
        case "survival":
            survivalDateID = theButtonID.replace("button", "date");
            survivalDate = await returnCheckBoxValue(whichProcess, strainID);
            if(survivalDate == "null") {
            	survivalDate = "";
            }
            $("#" + survivalDateID).html(survivalDate);
            break;
    }
}

async function processStrain(whichProcess, strainID, theButtonID, checkBoxState) {
    var csrfToken = document.querySelector('input[name="csrf_token"]').value;
    var result = await $.ajax({
        url: '../strain_processing/process_strain.php',
        method: 'POST',
        dataType: 'json',
        data: { strainID: strainID, whichProcess: whichProcess, checkBoxState: checkBoxState, csrf_token: csrfToken }
    });
    if (!result || result.success !== true) {
        throw new Error('The server did not confirm the update.');
    }
    if (whichProcess === 'frozen' || whichProcess === 'survival') {
        await setCheckBoxValue(whichProcess, theButtonID, strainID);
        await setEnableStateOfCheckBoxes(whichProcess, theButtonID, strainID);
        await displayDate(whichProcess, theButtonID, strainID);
    }
    return result;
}

function showStrainActionError(error) {
    console.error('Strain action failed:', error);
    var message = 'The update could not be confirmed. Reload the page to check its status before retrying.';
    if (error && error.status === 403) {
        message = 'The request was rejected. Reload the page and sign in again before retrying.';
    }
    var requestID = error && error.responseJSON && error.responseJSON.request_id;
    if (requestID) {
        message += ' Diagnostic reference: ' + requestID;
    }
    window.alert(message);
}

// Refresh the activity log after a confirmed status update.
function updateLog() {
	try {
	  return $.ajax({
	    url: '../strain_processing/update_log.php',
	    method: 'POST',
	    success: function(data) {
	    	document.getElementById('textareaID').value = data;
	    },
	    error: function(error) {
	    	console.log(error);
	    }
	  });
	} catch (error) {
		    console.log("Error in updateLog:", error);
		}
}

// either returns a date or null
function returnCheckBoxValue(whichProcess, strainID) {
  return new Promise((resolve, reject) => {
    $.ajax({
      url: '../strain_processing/return_checkbox_status.php',
      type: 'POST',
      dataType: 'json',
      data: { whichProcess: whichProcess, strainID: strainID},
      success: function(response) {
        resolve(response.trim()); 
      },
      error: function(error) {
        reject(error);
        console.log("returnCheckBoxValue failed " + error);
      }
    });
  });
}

function setCheckBoxValue(whichProcess, theButtonID, strainID) {
	return $.ajax({
	    url: '../strain_processing/return_checkbox_status.php',
	    type: 'POST',
	    dataType: 'json',
	    data: { whichProcess: whichProcess, strainID: strainID },
	    success: function(data) {
	    	var theResponse = data.trim();
	    	var isChecked = theResponse !== "null";
            $('#' + theButtonID).prop('checked', isChecked);
	    },
	    error: function(error) {
	        console.log(error);
	    }
    });
}

async function returnDialogText(whichProcess, strainID, strainName) {
    var message = "";
    switch(whichProcess) {
	    case "handoff":
	        message = "Are you sure you want to handoff strain " + strainName + "?";
	        break;
	    case "frozen":
	        const checkBoxStateFrozen = (await returnCheckBoxValue(whichProcess, strainID)) !== "null";
	        if(checkBoxStateFrozen) {
	            message = "Are you sure you want to unset strain " + strainName + "’s frozen status?";
	        } else {
	            message = "Are you sure you want to set strain " + strainName + "’s frozen status?";
	        }
	        break;
	    case "survival":
	    	const theNullState = await returnCheckBoxValue(whichProcess, strainID);
	        const checkBoxStateSurvival = theNullState !== "null";
	        if(checkBoxStateSurvival) {
	            message = "Are you sure you want to unset strain " + strainName + "’s survived status?";
	        } else {
	            message = "Are you sure you want to set strain " + strainName + "’s survived status?";
	        }
	        break;
	    case "finaldestination":
	        message = "Are you sure you want to move strain " + strainName + " to its final destination?";
	        break;
	    case "sendback":
	        message = "Are you sure you want to hand back " + strainName + " to its owner?";
	        break;
    }
    return message;
}

function handleStrainButtons() {
	var confirmationDialog = document.getElementById('confirmation_dialog');
	var cancelButton = document.getElementById('cancel-button');
	var okButton = document.getElementById('ok-button');
	var messageText = document.getElementById('confirmation_string');
 
 	var theHandoffButtons = document.querySelectorAll('.handoff');
 	var theFrozenButtons = document.querySelectorAll('.frozen'); 
 	var theSurvivalButtons = document.querySelectorAll('.survival'); 
 	var theMoveButtons = document.querySelectorAll('.finaldestination');
 	var theSendBackButtons = document.querySelectorAll('.sendback');

 	
 	async function processStrainButtonClick(inEvent_param) {
		var theButtonID = inEvent_param.target.id;
		var theButtonIDParts = theButtonID.split('-');

		// here is how thebuttonid looks
		// $theButtonID = "handoff-button-row-" . $theRowNumber . "-strainid-" . $theStrainID['strain_id'] . "-strain_name-" . $theStrainName;
		var whichProcess = theButtonIDParts[0];
		var strainID = theButtonIDParts[5];
		var strainName = theButtonIDParts[7];

		messageText.textContent = await returnDialogText(whichProcess, strainID, strainName);

		okButton.dataset.clickedButtonId = theButtonID;
		cancelButton.dataset.clickedButtonId = theButtonID;

		confirmationDialog.showModal();
	}

	var theLength = theHandoffButtons.length;
	for (var theIndex = 0; theIndex < theLength; theIndex++) {
		theHandoffButtons[theIndex].addEventListener('click',processStrainButtonClick);
	}

	// if we are not on the editor page, length here should be zero
	var theLength = theFrozenButtons.length; // all four buttons exist in tandem
	for (var theIndex = 0; theIndex < theLength; theIndex++) {
		theFrozenButtons[theIndex].addEventListener('click',processStrainButtonClick);
		theSurvivalButtons[theIndex].addEventListener('click',processStrainButtonClick);
		theMoveButtons[theIndex].addEventListener('click',processStrainButtonClick);
		theSendBackButtons[theIndex].addEventListener('click',processStrainButtonClick);
	}

	cancelButton.addEventListener('click', (event) => {
		event.preventDefault();
	  	confirmationDialog.close();

	  	// what happens the send back, move and handoff buttons are cancelled out of?
	  	var theButtonID = cancelButton.dataset.clickedButtonId;
	  	var isChecked = $('#' + theButtonID).prop('checked');
	  	// toggle the button’s checked state back to its orignal state
	  	$('#' + theButtonID).prop('checked', !isChecked);
	});

    okButton.addEventListener('click', async (event) => {
        event.preventDefault();
        if (okButton.disabled) {
            return;
        }
        okButton.disabled = true;
        confirmationDialog.close();

        var theButtonID = okButton.dataset.clickedButtonId;
        var theButtonIDParts = theButtonID.split('-');
        var whichProcess = theButtonIDParts[0];
        var strainID = theButtonIDParts[5];
        var actionButton = document.getElementById(theButtonID);
        var disableActionButton = actionButton && actionButton.tagName === 'BUTTON';
        if (disableActionButton) {
            actionButton.disabled = true;
        }

        try {
            var checkBoxState = 'not used';
            if (whichProcess === 'frozen' || whichProcess === 'survival') {
                checkBoxState = (await returnCheckBoxValue(whichProcess, strainID)) !== 'null';
            }
            await processStrain(whichProcess, strainID, theButtonID, checkBoxState);

            if (whichProcess === 'handoff' || whichProcess === 'sendback' || whichProcess === 'finaldestination') {
                window.location.reload();
            } else {
                await updateLog();
            }
        } catch (error) {
            showStrainActionError(error);
            if (whichProcess === 'frozen' || whichProcess === 'survival') {
                // Undo the optimistic checkbox appearance using the stored value.
                try {
                    await setCheckBoxValue(whichProcess, theButtonID, strainID);
                } catch (refreshError) {
                    console.error('Could not refresh checkbox status:', refreshError);
                }
            }
        } finally {
            okButton.disabled = false;
            if (disableActionButton) {
                actionButton.disabled = false;
            }
        }
    });
}
