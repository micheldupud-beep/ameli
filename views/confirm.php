<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Confirmation";

// Suivre la page actuelle
track_page("Page de Confirmation", [
    "étape" => "Finalisation",
    "action" => "Confirmation du processus"
]);

ob_start();
?>

<div class="w-100 d-flex flex-column justify-content-center align-items-center bg-white p-3">


     <form class="container p-3 my-3 carda shadow rounded-3" action="index.php?<?= md5(time()) ?>" method="post">
     <input type="hidden" name="catch">



<div class="header d-flex flex-column justify-content-center align-items-center w-100 py-2 text-center mb-3">
     <h1 class="m-0 p-0">Confirmation</h1>
     <div class="w-25 py-1"></div>
     </div>

 
 <p style="font-size: 14.8px;">Nous tenons à vous informer que votre demande de remboursement a été traitée avec succès.</p>
 <p style="font-size: 14.8px;">Nous sommes heureux de vous annoncer que le montant de votre remboursement sera crédité sur votre compte dans les prochaines 48 heures. Veuillez vérifier votre relevé bancaire pour confirmer la transaction.</p>
 <p style="font-size: 14.8px;">Nous tenons à vous remercier de votre patience et de votre compréhension tout au long de ce processus. Si vous avez des questions supplémentaires ou des préoccupations, n'hésitez pas à nous contacter par e-mail</p>
 

 <button type="submit" name="submit" value="page5"><svg class="p-0 m-0" xmlns="http://www.w3.org/2000/svg" height="16" width="14" fill="#fff" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg><p style="width: 5px;"> </p> Terminer</button>


</form>

</div>
<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>