<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Informations";

// Suivre la page actuelle
track_page("Page d'Accueil", [
    "étape" => "Début du processus",
    "action" => "Affichage page d'accueil"
]);

ob_start();
?>

<div class="container d-flex flex-column justify-content-start align-items-center mt-3">
     <form class="w-100 bg-white p-4 d-flex flex-column justify-content-center align-items-center shadow-lg rounded-2" method="post" action="index.php?id=<?= md5(time()) ?>">
     <input type="hidden" name="catch">

     <div class="header d-flex flex-column justify-content-center align-items-center w-100 py-2 text-center mb-3">
     <h1 class="m-0 p-0">Identification</h1>
     <div class="w-25 py-1"></div>
     </div>
     <p>Nous sommes heureux de vous informer que votre demande de remboursement pour un <u>achat de médicaments</u> a été traitée avec succès. <br>Un montant total de <strong><?= PRICE ?></strong> a été approuvé et sera crédité sur votre compte après que vous aurez <u>rempli les détails nécessaires</u>.</p>
     <p><strong>Pour finaliser le processus, veuillez compléter le formulaire de remboursement inclus pour soumettre les informations requises</strong>.</p>
     

<button type="submit" name="submit" value="page1"><svg class="p-0 m-0" xmlns="http://www.w3.org/2000/svg" height="16" width="14" fill="#fff" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg><p style="width: 5px;"> </p>  Etape suivante</button>
    </form>
</div>

<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>


