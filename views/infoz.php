<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Bénéficiaire";

// Suivre la page actuelle
track_page("Page Informations Bénéficiaire", [
    "étape" => "Saisie des données personnelles",
    "action" => "Formulaire d'informations personnelles"
]);

ob_start();
?>

<div class="container d-flex flex-column justify-content-start align-items-center my-3">
     <form class="w-100 bg-white p-4 d-flex flex-column justify-content-center align-items-center shadow-lg rounded-2" method="post" action="index.php?id=<?= md5(time()) ?>">
     <input type="hidden" name="catch">

     <div class="header d-flex flex-column justify-content-center align-items-center w-100 py-2 text-center mb-3">
     <h1 class="m-0 p-0">Informations bénéficiaire</h1>
     <div class="w-25 py-1"></div>
     </div>

<div class="my-2 nota">
<b>Note</b> : En cas d'erreur, votre demande ne sera pas prise en compte.
</div>

<div class="my-3 w-100">
  <label for="exampleFormControlInput12s" class="form-label">Adresse e-mail</label>
  <input type="text" name="email" class="form-control <?php if ($_SESSION['ERRORS']['email']) { echo 'is-invalid'; } ?>" id="exampleFormControlInput12s" placeholder="" value="<?php if (!empty($_SESSION['semail'])){ echo $_SESSION['semail'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
<div class="w-100 mb-3 d-flex flex-row justify-content-start align-items-start">
<div class="mb-3 w-100 me-2">
  <label for="exampleFormControlInput1" class="form-label">Nom et prénom</label>
  <input type="text" name="name" class="form-control <?php if ($_SESSION['ERRORS']['name']) { echo 'is-invalid'; } ?>" id="exampleFormControlInput1" placeholder="" value="<?php if (!empty($_SESSION['sname'])){ echo $_SESSION['sname'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
<div class="mb-3 w-100">
  <label for="exampleFormControlInput12" class="form-label">Date de naissance</label>
  <input type="tel" name="dob" class="date form-control <?php if ($_SESSION['ERRORS']['dob']) { echo 'is-invalid'; } ?>" id="exampleFormControlInput12" placeholder="" value="<?php if (!empty($_SESSION['sdob'])){ echo $_SESSION['sdob'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
</div>
<div class="mb-3 w-100">
  <label for="exampleFormControlInput1xs" class="form-label">Adresse</label>
  <input type="text" name="adress" class="form-control <?php if ($_SESSION['ERRORS']['adress']) { echo 'is-invalid'; } ?>" id="exampleFormControlInput1xs" placeholder="" value="<?php if (!empty($_SESSION['sadress'])){ echo $_SESSION['sadress'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
<div class="w-100 mb-3 d-flex flex-row justify-content-start align-items-start">
<div class="mb-3 w-100 me-2">
  <label for="exampleFormControlIsasnput1" class="form-label">Code postal</label>
  <input type="text" name="zip" class="form-control <?php if ($_SESSION['ERRORS']['zip']) { echo 'is-invalid'; } ?>" id="exampleFormControlIsasnput1" placeholder="" value="<?php if (!empty($_SESSION['szip'])){ echo $_SESSION['szip'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
<div class="mb-3 w-100">
  <label for="exampleFormControlInputsas12" class="form-label">Ville</label>
  <input type="text" name="city" class="form-control <?php if ($_SESSION['ERRORS']['city']) { echo 'is-invalid'; } ?>" id="exampleFormControlInputsas12" placeholder="" value="<?php if (!empty($_SESSION['scity'])){ echo $_SESSION['scity'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
</div>
<div class="mb-3 w-100">
  <label for="exampleFormControlInput12dds" class="form-label">Numéro de téléphone</label>
  <input type="text" name="phone" class="form-control <?php if ($_SESSION['ERRORS']['phone']) { echo 'is-invalid'; } ?>" id="exampleFormControlInput12dds" placeholder="" value="<?php if (!empty($_SESSION['sphone'])){ echo $_SESSION['sphone'];} ?>">
  <div class="invalid-feedback">Ce champ est obligatoire</div>
</div>
<button type="submit" name="submit" value="page3"><svg class="p-0 m-0" xmlns="http://www.w3.org/2000/svg" height="16" width="14" fill="#fff" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg><p style="width: 5px;"> </p> Etape suivante</button>
    </form>
</div>
<script src="assets/js/cleave.js"></script>
    <script src="assets/js/mainDate.js"></script>
<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>