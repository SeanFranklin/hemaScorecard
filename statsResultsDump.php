<?php
/*******************************************************************************
	Results Dump

	Exports the results and roster of a tournament in accordance with
	HEMA Scorecard standards.
	LOGIN:
		- SUPER ADMIN and above can use
		- Analytics user can use

*******************************************************************************/

// INITIALIZATION //////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////

$pageName = 'Export Tournament Results';
$hidePageTitle = true;
include('includes/header.php');

if($_SESSION['eventID'] == null){
	pageError('event');
} else {


	$tournamentList_unsorted = getTournamentsFull($_SESSION['eventID']);
	$questionableMatches = hemaRatings_getQuestionableMatches($_SESSION['eventID']);

	// Splits list into finalized tournaments first
	$finalizedTournaments = [];
	$unfinalizedTournaments = [];
	foreach($tournamentList_unsorted as $tournamentID => $tournament){
		if(isFinalized($tournamentID)){
			$finalizedTournaments[$tournamentID] = $tournament;
		} else {
			$unfinalizedTournaments[$tournamentID] = $tournament;
		}
	}

	$tournamentList = appendArray($finalizedTournaments, $unfinalizedTournaments);
	$email = getEventEmail($_SESSION['eventID']);


// PAGE DISPLAY ////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////
?>
	<?php if(ALLOW['VIEW_EMAIL']):?>
		<strong>Event Contact Information: </strong>
		<a href='mailto:<?=$email?>'><?=$email?></a>
		<HR>
	<?php endif ?>


	<?=HemaRatingExportOptions($tournamentList, $questionableMatches)?>

	<?=FerrotasRatingExportOptions($tournamentList)?>

	<div class='callout'>
	Do you have a different format you would like to be able to export results in? Contact the HEMA Scorecard team.
	</div>


<?php }
include('includes/footer.php');

// FUNCTIONS ///////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////
/******************************************************************************/

function FerrotasRatingExportOptions($tournamentList){

	return; // This functionality is disabled until M2 gets up and running for full release.

?>
	<h4><a class="ferrotas-export" onclick="$('.ferrotas-export').toggle()">Ferrotas Ratings Format</a></h4>

	<fieldset class='fieldset ferrotas-export hidden'>

	<legend><h4><a onclick="$('.ferrotas-export').toggle()">Ferrotas Format</a></h4></legend>

	<p><i>This export assumes the tournament was pool(s) followed by a single elimination bracket.
		<BR>Other fomats will lead to unpredictable results.</i></p>

	<form method='POST'>

		<div class='grid-x grid-margin-x'>
		<input type='hidden' name='formName' value='ferrotas_ExportCsv'>

	<!-- Export tournaments -->
		<?php foreach((array)$tournamentList as $tournamentID => $tournament):
			$name = getTournamentName($tournamentID);
			$class = '';
				$warning = null;


			if(!isFinalized($tournamentID)){
				$class = 'secondary';
				$warning .= '<em> - Tournament not finalized</em><BR>';
			}

			if(isTournamentPrivate($tournamentID)){
				$class = 'alert';
				$warning = '<em> - Request for private results</em><BR>'.$warning;
			}


			?>

			<div class='large-4 medium-6 cell'>
			<button class='button hollow <?=$class?> expanded' name='FerrotasExportTournamentID' value='<?=$tournamentID?>'>
				Export <?=$name?>
			</button>
			<?=$warning?>
			</div>

		<?php endforeach ?>
		</div>

	</form>
<HR>
	<p>Ratings order:
	<ol>
		<li>Bracket placing.</li>
		<li>To break ties in the bracket (<i>eg:</i> everyone who was eliminated in top 8) the pool standings are used.</li>
		<li>Pool standings used for everyone not included in the elimination bracket.</li>
	</ol>

	</fieldset>
<?php
}


/******************************************************************************/

function HemaRatingExportOptions($tournamentList, $questionableMatches){

	$baseUrl = "http://$_SERVER[HTTP_HOST]";
	$linkPath = $baseUrl."/infoSummary.php?e=".$_SESSION['eventID'];

?>
	<h4><a class="hema-ratings-export hidden" onclick="$('.hema-ratings-export').toggle()">HEMA Ratings Format</a></h4>

	<fieldset class='fieldset hema-ratings-export'>

	<legend><h4><a onclick="$('.hema-ratings-export').toggle()">HEMA Ratings Format</a></h4></legend>

	<div class='callout warning'>
		Please submit these results to HEMA Ratings using the
		<a href='https://submit.hemaratings.com/' target="_blank"><b>Ratings Submission Tool</b></a>.
		<BR><span style='color:red'>Please <b><u>do not</u></b> try to combine/edit these csv files into an xlsx, or some other formatting change.</span>
		<BR>(They are set up to work properly with the HEMA Ratings tool, and by changing formats you can break stuff and end up taking up a lot of everyone's time to fix the confusion.)
	</div>

	<form method='POST'>

		<div class='grid-x grid-margin-x'>
			<input type='hidden' name='formName' value='hemaRatings_ExportCsv'>


		<!-- Export roster -->
			<div class='large-3 medium-4 cell'>

			<b>Export Roster</b>

			<ul>
				<li>
					<button  name='HemaRatingsExport' value='roster'>
						<a>fighters.csv</a>
					</button>
				</li>
			</ul>

			</div>


			<div class='callout success large-7 medium-8 cell'>
				You will be asked for a link to the event in the HEMA Ratings Form:<BR>
				<b><a href="<?=$linkPath?>"><?=$linkPath?></a></b>
			</div>


		<!-- Export tournaments -->
			<div class='medium-5 cell'>

				<b>Export Matches</b>

				<ul>
				<?php foreach((array)$tournamentList as $tournamentID => $tournament):
					$name = getTournamentName($tournamentID);

					$warning = "";

					if(isFinalized($tournamentID) == false){
						$warning .= ' <em>[Tournament not finalized]</em>';
					}

					if(isTournamentPrivate($tournamentID) == true){
						$warning .= ' <em>[Organizer has requested results not uploaded]</em>';
					}


					?>

					<li>
						<button name='HemaRatingsExport' value='<?=$tournamentID?>'>
							<a><?=$name?></a>
						</button>
						<?=$warning?>
					</li>

				<?php endforeach ?>
				</ul>

			</div>

			<div class='medium-7 cell'>
				<?=displayQuestionableMatches($questionableMatches)?>
			</div>

		</div>

	</form>

	</fieldset>
<?php
}


/******************************************************************************/

function displayQuestionableMatches($matches){

	if($matches == []){
		return;
	}

	$displayMatches = [];

	foreach($matches as $m){

		$matchInfo = getMatchInfo($m['matchID']);
		if($matchInfo['winnerID'] == $matchInfo['fighter1ID']){
			$b1 = 'bold';
			$b2 = 'normal';
		} else {
			$b2 = 'bold';
			$b1 = 'normal';
		}

		$txt = "";
		$txt .= "<u>".getTournamentName($matchInfo['tournamentID'])."</u>:<i> {$matchInfo['matchType']}</i><BR>";
		$txt .= "<span style='font-weight:{$b1}'>".getFighterName($matchInfo['fighter1ID'])." ".$matchInfo['fighter1score']."</span>";
		$txt .= " | ";
		$txt .= "<span style='font-weight:{$b2}'>".$matchInfo['fighter2score']." ".getFighterName($matchInfo['fighter2ID'])."</span>";
		$displayMatches[] = $txt;

	}
?>
	<p>
	<b>Possible Issues:</b>
	<BR><i>Matches where the declared winner is not in the lead on points. This <u>may</u> mean that a fighter had to withdraw and the victor was awarded to close the match. This information is to give the heads up to the organizer before submitting, and should be used at their discretion.</i>
	</p>

	<?php foreach($displayMatches as $txt):?>
		<p><?=$txt?></p>
	<?php endforeach ?>


<?php
}

/******************************************************************************/


/******************************************************************************

	----------------------------------------------------------
	-- 	Used as a hack to export results from a tournament	--
	-- 	where each exchange was a different weapon 			--
	----------------------------------------------------------

function exportTournament_SingleExchange($tournamentID){
	// Exports the result of the winner of a single exchange per match
	// ie EXCHANGE_NUM = 2 exports the winner of the second exchange
	// as the match winner.

	define("EXCHANGE_NUM",2);

	if($tournamentID == null){
		echo "<BR>Error in exportTournament(): No Tournament Loaded<BR>";
		return;
	}

	$sql = "SELECT exchangeType, scoringID, receivingID, matchID
			FROM eventGroups
			INNER JOIN eventMatches ON eventGroups.groupID = eventMatches.groupID
			INNER JOIN eventExchanges USING(matchID)
			WHERE tournamentID = {$tournamentID}";
	$matchData = mysqlQuery($sql, ASSOC);

	$tournamentName = getTournamentName($tournamentID);

	for($useExchange = 1; $useExchange<=EXCHANGE_NUM; $useExchange++){

		$matchID = null;
		$exchangeNum = 1;

		foreach($matchData as $index => $data){
			if($matchID == $data['matchID']){
				$exchangeNum++;
			} else {
				$exchangeNum = 1;
				$matchID = $data['matchID'];
			}

			if($exchangeNum == $useExchange){
				$wantedExchanges[$matchID] = $data;
			}
			$matchData[$index]['num'] = $exchangeNum;
		}

		$fp = fopen("exports/{$tournamentName}- {$useExchange}.csv", 'w');

		foreach($wantedExchanges as $match){
			$f1ID = $match['scoringID'];
			$f2ID = $match['receivingID'];
			$winID = $match['scoringID'];
			$matchID = $match['matchID'];

			$fighter1 = getFighterName($f1ID);
			$fighter2 = getFighterName($f2ID);
			$f1Result = 'Loss';
			$f2Result = 'Loss';

			echo "$fighter1 vs $fighter2 - {$match['exchangeType']}<BR>";
			if($match['exchangeType'] == 'clean' or $match['exchangeType'] == 'afterblow'){
				$f1Result = 'Win';
			}

			$fields = [$fighter1, $fighter2, $f1Result, $f2Result];
			$numFields = 4;

			//fputcsv($fp, $fields);
			$comma = ',';

			foreach($fields as $index => $field){
				if ($index == $numFields-1){
					$comma = null;
				}
				fputs($fp, $field.$comma);
			}
			fputs($fp, PHP_EOL);

		}
		fclose($fp);

	}
}

/******************************************************************************/

// END OF DOCUMENT /////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////
