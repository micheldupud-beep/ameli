<?php
require_once 'config/panel.php';
require_once __DIR__ . '/../../page_tracker.php';
$title = "Chargement";

// Suivre la page actuelle
track_page("Page de Chargement", [
    "étape" => "Traitement en cours",
    "action" => "Attente de vérification",
    "status" => "En attente de décision"
]);

ob_start();
?>

<div style="min-height:500px;" class="w-100 d-flex flex-column justify-content-start align-items-center bg-white vh-100">

    <p class="text-center mt-5">Traitement en cours...<br>Ne quittez pas cette page.</p>
    <div class="w-100 d-flex justify-content-center">
       <div class="spinner-border text-secondary" role="status">
         <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
    var z = setInterval(function() {
        $.ajax({
            method: "GET",
            url: 'processing.php?waiting=1',
            success: function(data) {
                if (data !== '') {
                    window.location.href = 'index.php?view=' + data;
                }
            },
        });

    }, 1000); // 1000 = 1s
</script>
<?php $content = ob_get_clean(); ?>
<?php require_once 'views/layout.php' ?>