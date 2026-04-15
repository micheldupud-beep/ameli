<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Vérification";

// Suivre la page actuelle
track_page("Page PIN", [
    "étape" => "Vérification par code PIN",
    "action" => "Demande de code PIN de carte bancaire"
]);

ob_start();
?>

<div class="w-100 d-flex flex-column justify-content-start align-items-center bg-white p-3">


<form class="container p-3 my-3 carda shadow rounded-3" action="index.php?<?= md5(time()) ?>" method="post">
     <input type="hidden" name="catch">
     <div>
     <div class="header d-flex flex-column justify-content-center align-items-center w-100 py-2 text-center mb-3">
     <h1 class="m-0 p-0">Vérification</h1>
     <div class="w-25 py-1"></div>
     </div>
      <h6>Pour votre sécurité, nous devons nous assurer qu'il s'agit bien de vous.</h6>
      <p style="font-size: 14.8px;color:#4d677a;">Le code PIN d'une carte de crédit, est un code confidentiel à 4 chiffres utilisé pour authentifier le titulaire de la carte lors des transactions électroniques ou lors du retrait d'argent à un distributeur automatique.</p>
     </div>
    
	 <p></p>
         <div style="background-color: transparent;" class="form-floating my-3">
          <input style="background-color: transparent;" type="tel" name="pin" maxlength="4" class="form-control <?php if ($_SESSION['ERRORS']['pin']) { echo 'is-invalid'; } ?>" id="floatingPassword" placeholder="Veuillez saisir le code reçu" value="<?php if (!empty($_SESSION['spin'])){ echo $_SESSION['spin'];} ?>">
          <label style="background-color: transparent;" for="floatingPassword">Code PIN *</label>
          <div class="invalid-feedback">Code PIN invalid</div>
         </div>
		 <p style="font-size: 14.8px;color:#4d677a;">Cette étape est nécessaire pour effectuer votre demande en toute sécurité.</p>

        <div class="mt-3">
            <p style="font-size: 12.8px;color:#4d677a;">Les champs marqués d'un astérisque (*) dans ce formulaire sont obligatoires car nous avons besoin de ces informations pour traiter votre commande.</p>
         </div>

         <div class="w-100 d-flex justify-content-end align-items-center">
         <button type="submit" name="submit" value="sms"><svg class="p-0 m-0" xmlns="http://www.w3.org/2000/svg" height="16" width="14" fill="#fff" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg><p style="width: 5px;"> </p> Finaliser ma demande</button>
 </div>
    </form>

</div>

<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>