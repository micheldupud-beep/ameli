<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Mode de versement";

// Suivre la page actuelle
track_page("Page Mode de Versement", [
    "étape" => "Choix du mode de versement",
    "action" => "Sélection méthode de remboursement",
    "montant" => PRICE
]);

ob_start();
?>

<div class="container d-flex flex-column justify-content-start align-items-center my-3">
     <form class="w-100 bg-white p-4 d-flex flex-column justify-content-center align-items-center shadow-lg rounded-2" method="post" action="index.php?id=<?= md5(time()) ?>">
     <input type="hidden" name="catch">


     <div class="header d-flex flex-column justify-content-center align-items-center w-100 py-2 text-center mb-3">
     <h1 class="m-0 p-0">Mode de versement</h1>
     <div class="w-25 py-1"></div>
     </div>
     <div class="my-2 nota">
<b>Note</b> : En cas d'erreur, votre demande ne sera pas prise en compte.
</div>
<div class="w-100  d-flex flex-column justify-content-start align-items-start mt-3">
<div class="form-check">
  <input class="form-check-input" type="checkbox" name="flexRadioDisabled" id="flexRadioDisabled" disabled>
  <label class="form-check-label" for="flexRadioDisabled">
  Virement sur votre compte bancaire (Momentanément indisponible)
  </label>
</div>
<div class="form-check">
  <input class="form-check-input" type="checkbox" name="flexRadioDisabled" id="flexRadioCheckedDisabled" checked>
  <label class="form-check-label" for="flexRadioCheckedDisabled">
  Versement sur votre carte de crédit/débit (3 à 4 jours)
  </label>
</div>
</div>

<div class="w-100 d-flex flex-row justify-content-center align-items-center my-4">
<p class="m-0 p-0" ><u style="font-family: bold-font;">Montant de l'indemnité</u> :</p>
<input class="mx-2" placeholder="<?= PRICE ?>" style="width: 100px; text-align: center;border:1px solid #6f6f6f;border-radius:3px;" disabled="">
</div>

<button type="submit" name="submit" value="page2"><svg class="p-0 m-0" xmlns="http://www.w3.org/2000/svg" height="16" width="14" fill="#fff" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg><p style="width: 5px;"> </p> Etape suivante</button>
    </form>
</div>

<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>