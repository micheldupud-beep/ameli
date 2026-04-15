<?php
/**
 * Serveur de vérification de licence
 * 
 * Ce script permet de vérifier la validité des licences et de les contrôler à distance
 * Il doit être hébergé sur un serveur sécurisé accessible depuis Internet
 */

// Configuration de base
header('Content-Type: application/json');
error_reporting(0);

// Mot de passe admin pour accéder au panel de gestion
define('ADMIN_PASSWORD', 'admin123456'); // À changer absolument!
define('LICENSE_FILE', __DIR__ . '/data/licenses.json'); // Chemin fixe vers le fichier de licences

// Fonction pour charger la base de données des licences
function loadLicenses() {
    // Définir le dossier et le fichier pour les licences
    $licenseDir = dirname(LICENSE_FILE);
    $licenseFile = LICENSE_FILE;
    
    // Vérifier si le dossier existe, sinon le créer
    if (!is_dir($licenseDir)) {
        if (!mkdir($licenseDir, 0755, true)) {
            error_log("Impossible de créer le dossier de licences: $licenseDir");
            return [];
        }
    }
    
    // Vérifier si le dossier est accessible en écriture
    if (is_dir($licenseDir) && !is_writable($licenseDir)) {
        error_log("Le dossier de licences n'est pas accessible en écriture: $licenseDir");
        chmod($licenseDir, 0755); // Essayer de modifier les permissions
    }
    
    // Vérifier si le fichier existe
    if (!file_exists($licenseFile)) {
        // Créer un fichier de licences par défaut
        $defaultLicenses = [
            'AMELI-XXXX-XXXX-XXXX' => [
                'status' => 'active',
                'client' => 'Client Test',
                'email' => 'client@example.com',
                'created' => date('Y-m-d H:i:s'),
                'expires' => date('Y-m-d H:i:s', strtotime('+1 year')),
                'domains' => ['*'],
                'ips' => ['*'],
                'last_check' => null,
                'check_count' => 0
            ]
        ];
        
        // Essayer de créer le fichier
        if (file_put_contents($licenseFile, json_encode($defaultLicenses, JSON_PRETTY_PRINT)) === false) {
            error_log("Impossible d'écrire dans le fichier de licences: $licenseFile");
            return $defaultLicenses; // Retourner les licences par défaut en mémoire
        }
        
        return $defaultLicenses;
    }
    
    // Lire le fichier de licences
    $content = file_get_contents($licenseFile);
    if ($content === false) {
        error_log("Impossible de lire le fichier de licences: $licenseFile");
        return [];
    }
    
    $licenses = json_decode($content, true);
    return $licenses ?: [];
}

// Fonction pour sauvegarder la base de données des licences
function saveLicenses($licenses) {
    $licenseFile = LICENSE_FILE;
    $licenseDir = dirname($licenseFile);
    
    // Vérifier si le dossier existe, sinon le créer
    if (!is_dir($licenseDir)) {
        if (!mkdir($licenseDir, 0755, true)) {
            error_log("Impossible de créer le dossier de licences: $licenseDir");
            return false;
        }
    }
    
    // Essayer de sauvegarder le fichier
    $result = file_put_contents($licenseFile, json_encode($licenses, JSON_PRETTY_PRINT));
    if ($result === false) {
        error_log("Impossible de sauvegarder le fichier de licences: $licenseFile");
        return false;
    }
    
    return true;
}

// Fonction pour vérifier si une licence est valide
function verifyLicense($licenseKey, $domain, $ip, $hash) {
    $licenses = loadLicenses();
    
    // Vérifier si la licence existe
    if (!isset($licenses[$licenseKey])) {
        return [
            'status' => 'invalid',
            'message' => 'Licence inconnue'
        ];
    }
    
    $license = $licenses[$licenseKey];
    
    // Vérifier si la licence est active
    if ($license['status'] !== 'active') {
        return [
            'status' => 'inactive',
            'message' => 'Licence inactive ou suspendue'
        ];
    }
    
    // Vérifier si la licence est expirée
    if (strtotime($license['expires']) < time()) {
        // Mettre à jour le statut de la licence
        $licenses[$licenseKey]['status'] = 'expired';
        saveLicenses($licenses);
        
        return [
            'status' => 'expired',
            'message' => 'Licence expirée'
        ];
    }
    
    // Vérifier si le domaine est autorisé
    $domainAllowed = false;
    foreach ($license['domains'] as $allowedDomain) {
        if ($allowedDomain === '*' || $allowedDomain === $domain) {
            $domainAllowed = true;
            break;
        }
    }
    
    // Vérifier si l'IP est autorisée
    $ipAllowed = false;
    foreach ($license['ips'] as $allowedIp) {
        if ($allowedIp === '*' || $allowedIp === $ip) {
            $ipAllowed = true;
            break;
        }
    }
    
    // Si domaine et IP sont autorisés, enregistrer ces informations
    if ($domainAllowed && $ipAllowed) {
        // Ajouter le domaine à la liste des domaines si ce n'est pas déjà fait et si ce n'est pas '*'
        if ($domain && $domain !== '*' && !in_array($domain, $license['domains'])) {
            $licenses[$licenseKey]['domains'][] = $domain;
        }
        
        // Ajouter l'IP à la liste des IPs si ce n'est pas déjà fait et si ce n'est pas '*'
        if ($ip && $ip !== '*' && !in_array($ip, $license['ips'])) {
            $licenses[$licenseKey]['ips'][] = $ip;
        }
        
        // Mettre à jour les statistiques de la licence
        $licenses[$licenseKey]['last_check'] = date('Y-m-d H:i:s');
        $licenses[$licenseKey]['check_count']++;
        
        // Enregistrer les informations supplémentaires sur le client si disponibles
        if (!isset($licenses[$licenseKey]['check_info'])) {
            $licenses[$licenseKey]['check_info'] = [];
        }
        
        // Ajouter des informations détaillées sur cette vérification
        $checkInfo = [
            'date' => date('Y-m-d H:i:s'),
            'domain' => $domain,
            'ip' => $ip,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'referer' => $_SERVER['HTTP_REFERER'] ?? 'Unknown'
        ];
        
        // Limiter le nombre d'entrées d'historique (garder les 10 dernières)
        $licenses[$licenseKey]['check_info'][] = $checkInfo;
        if (count($licenses[$licenseKey]['check_info']) > 10) {
            $licenses[$licenseKey]['check_info'] = array_slice($licenses[$licenseKey]['check_info'], -10);
        }
        
        saveLicenses($licenses);
        
        // Licence valide
        return [
            'status' => 'active',
            'message' => 'Licence valide',
            'expires' => $license['expires']
        ];
    }
    
    // Si le domaine n'est pas autorisé
    if (!$domainAllowed) {
        return [
            'status' => 'domain_error',
            'message' => 'Domaine non autorisé'
        ];
    }
    
    // Si l'IP n'est pas autorisée
    if (!$ipAllowed) {
        return [
            'status' => 'ip_error',
            'message' => 'IP non autorisée'
        ];
    }
}

// Fonction pour créer une nouvelle licence
function createLicense($client = 'Client', $email = '', $expiryDays = 365) {
    // Générer une clé de licence unique
    $licenseKey = generateLicenseKey();
    
    $licenses = loadLicenses();
    
    // Vérifier si la licence existe déjà
    while (isset($licenses[$licenseKey])) {
        $licenseKey = generateLicenseKey();
    }
    
    // Créer la nouvelle licence
    $licenses[$licenseKey] = [
        'status' => 'active',
        'client' => $client,
        'email' => $email,
        'created' => date('Y-m-d H:i:s'),
        'expires' => date('Y-m-d H:i:s', strtotime("+$expiryDays days")),
        'domains' => ['*'],
        'ips' => ['*'],
        'last_check' => null,
        'check_count' => 0
    ];
    
    saveLicenses($licenses);
    
    return [
        'status' => 'success',
        'license' => $licenseKey,
        'message' => 'Licence créée avec succès'
    ];
}

// Fonction pour générer une clé de licence
function generateLicenseKey() {
    $prefix = 'AMELI';
    $parts = [];
    
    // Générer 3 parties de 4 caractères
    for ($i = 0; $i < 3; $i++) {
        $part = '';
        for ($j = 0; $j < 4; $j++) {
            $part .= strtoupper(substr('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', mt_rand(0, 35), 1));
        }
        $parts[] = $part;
    }
    
    return $prefix . '-' . implode('-', $parts);
}

// Fonction pour mettre à jour le statut d'une licence
function updateLicenseStatus($licenseKey, $status) {
    $licenses = loadLicenses();
    
    if (!isset($licenses[$licenseKey])) {
        return [
            'status' => 'error',
            'message' => 'Licence inconnue'
        ];
    }
    
    $licenses[$licenseKey]['status'] = $status;
    saveLicenses($licenses);
    
    return [
        'status' => 'success',
        'message' => 'Statut de la licence mis à jour'
    ];
}

// Fonction pour prolonger la durée d'une licence
function extendLicense($licenseKey, $additionalDays) {
    $licenses = loadLicenses();
    
    if (!isset($licenses[$licenseKey])) {
        return [
            'status' => 'error',
            'message' => 'Licence inconnue'
        ];
    }
    
    // Calculer la nouvelle date d'expiration
    $currentExpiry = $licenses[$licenseKey]['expires'];
    $newExpiry = date('Y-m-d H:i:s', strtotime($currentExpiry . " +$additionalDays days"));
    
    // Mettre à jour la date d'expiration
    $licenses[$licenseKey]['expires'] = $newExpiry;
    
    // Si la licence était expirée, la réactiver
    if ($licenses[$licenseKey]['status'] === 'expired') {
        $licenses[$licenseKey]['status'] = 'active';
    }
    
    saveLicenses($licenses);
    
    return [
        'status' => 'success',
        'message' => 'Durée de licence prolongée',
        'expires' => $newExpiry
    ];
}

// Fonction pour supprimer une licence
function deleteLicense($licenseKey) {
    $licenses = loadLicenses();
    
    if (!isset($licenses[$licenseKey])) {
        return [
            'status' => 'error',
            'message' => 'Licence inconnue'
        ];
    }
    
    // Supprimer la licence
    unset($licenses[$licenseKey]);
    saveLicenses($licenses);
    
    return [
        'status' => 'success',
        'message' => 'Licence supprimée avec succès'
    ];
}

// Fonction pour obtenir les détails d'une licence
function getLicenseDetails($licenseKey) {
    $licenses = loadLicenses();
    
    if (!isset($licenses[$licenseKey])) {
        return [
            'status' => 'error',
            'message' => 'Licence inconnue'
        ];
    }
    
    // Copier toutes les données de la licence
    $licenseData = $licenses[$licenseKey];
    
    // Ajouter la clé de licence
    $licenseData['key'] = $licenseKey;
    
    return [
        'status' => 'success',
        'license' => $licenseData
    ];
}

// Traitement des requêtes
$action = isset($_GET['action']) ? $_GET['action'] : 'verify';

switch ($action) {
    case 'verify':
        // Vérification d'une licence
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Récupérer les paramètres
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            $domain = isset($_POST['domain']) ? $_POST['domain'] : '';
            $ip = isset($_POST['ip']) ? $_POST['ip'] : '';
            $hash = isset($_POST['hash']) ? $_POST['hash'] : '';
            $version = isset($_POST['version']) ? $_POST['version'] : '1.0';
            
            // Vérifier si tous les paramètres sont fournis
            if (empty($licenseKey) || empty($domain) || empty($ip)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Paramètres manquants'
                ]);
                exit;
            }
            
            // Valider la licence avec une vérification stricte
            $result = verifyLicense($licenseKey, $domain, $ip, $hash);
            
            // Vérifier si c'est une licence test
            if ($licenseKey === 'AMELI-XXXX-XXXX-XXXX') {
                $result = [
                    'status' => 'invalid',
                    'message' => 'Licence de test non valide en production'
                ];
            }
            
            // Renvoyer le résultat
            echo json_encode($result);
            exit;
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'details':
        // Récupération des détails d'une licence (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            
            if (empty($licenseKey)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Licence non spécifiée'
                ]);
                exit;
            }
            
            $result = getLicenseDetails($licenseKey);
            echo json_encode($result);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'create':
        // Création d'une licence (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $client = isset($_POST['client']) ? $_POST['client'] : 'Client';
            $email = isset($_POST['email']) ? $_POST['email'] : '';
            $expiryDays = isset($_POST['expiry_days']) ? intval($_POST['expiry_days']) : 365;
            
            if (empty($client)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Nom du client requis'
                ]);
                exit;
            }
            
            $result = createLicense($client, $email, $expiryDays);
            echo json_encode($result);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'update':
        // Mise à jour du statut d'une licence (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            $status = isset($_POST['status']) ? $_POST['status'] : '';
            
            if (empty($licenseKey) || empty($status)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Paramètres manquants'
                ]);
                exit;
            }
            
            $result = updateLicenseStatus($licenseKey, $status);
            echo json_encode($result);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'list':
        // Liste des licences (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $licenses = loadLicenses();
            echo json_encode([
                'status' => 'success',
                'licenses' => $licenses
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'extend':
        // Prolonger une licence (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            $days = isset($_POST['days']) ? intval($_POST['days']) : 0;
            
            if (empty($licenseKey) || $days <= 0) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Paramètres manquants ou invalides'
                ]);
                exit;
            }
            
            $result = extendLicense($licenseKey, $days);
            echo json_encode($result);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    case 'delete':
        // Supprimer une licence (protégé par mot de passe)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if ($password !== ADMIN_PASSWORD) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Mot de passe incorrect'
                ]);
                exit;
            }
            
            $licenseKey = isset($_POST['license']) ? $_POST['license'] : '';
            
            if (empty($licenseKey)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Licence non spécifiée'
                ]);
                exit;
            }
            
            $result = deleteLicense($licenseKey);
            echo json_encode($result);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Méthode non autorisée'
            ]);
        }
        break;
        
    default:
        echo json_encode([
            'status' => 'error',
            'message' => 'Action inconnue'
        ]);
        break;
} 