<?php
$pageActuelle = 'notifications';
$titrePage = 'Notifications';
$descriptionPage = 'Suivez vos alertes et informations importantes';
require_once '../../config/db.php';

// Identifiant de l'étudiant connecté
$etudiant_id = 1;

// Convertit une date en durée relative ("Il y a 4 jours")
function tempsEcoule(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if ($ts === false) return '';
    $diff = max(0, time() - $ts);

    if ($diff < 3600) {
        $n = max(1, (int) floor($diff / 60));
        return "Il y a $n minute" . ($n > 1 ? 's' : '');
    }
    if ($diff < 86400) {
        $n = (int) floor($diff / 3600);
        return "Il y a $n heure" . ($n > 1 ? 's' : '');
    }
    if ($diff < 2592000) {
        $n = (int) floor($diff / 86400);
        return "Il y a $n jour" . ($n > 1 ? 's' : '');
    }
    $n = (int) floor($diff / 2592000);
    return "Il y a $n mois";
}

// Style de l'icône selon le type de notification
$styles = [
    'success' => ['bg-emerald-50 text-emerald-600', 'fa-solid fa-check'],
    'info'    => ['bg-blue-50 text-blue-500', 'fa-regular fa-bell'],
    'warning' => ['bg-amber-50 text-amber-600', 'fa-regular fa-bell'],
];

$notifications = [];
try {
    // Récupération des notifications de l'étudiant
    $stmt = $pdo->prepare("
        SELECT * FROM notifications
        WHERE etudiant_id = ? OR etudiant_id IS NULL
        ORDER BY created_at DESC
    ");
    $stmt->execute([$etudiant_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Utilisation des données de secours en cas d'absence de table
}

// Liste unique utilisée pour l'affichage et les compteurs
// Format : [type, titre, message, temps écoulé, lue (bool)]
$liste = [];
if (count($notifications) > 0) {
    foreach ($notifications as $n) {
        $type = isset($styles[$n['type'] ?? '']) ? $n['type'] : 'info';
        $liste[] = [
            $type,
            $n['titre'] ?? '',
            $n['message'] ?? '',
            tempsEcoule($n['created_at'] ?? null),
            isset($n['lu']) ? (bool) $n['lu'] : true,
        ];
    }
} else {
    // Notifications de démonstration conformes à la maquette
    $liste = [
        ['success', 'Inscription validée', "Votre inscription pour l'année 2024-2025 a été confirmée", 'Il y a 4 jours', false],
        ['info', 'Nouveau document disponible', 'Le syllabus du cours de Réseaux est maintenant disponible', 'Il y a 2 jours', false],
        ['warning', 'Rappel : Paiement des frais', 'Le délai de paiement des frais de scolarité expire le 30/09/2024', 'Il y a 2 jours', true],
        ['info', "Mise à jour de l'emploi du temps", "L'emploi du temps de la semaine prochaine a été mis à jour", 'Il y a 4 jours', true],
        ['success', 'Résultats publiés', 'Les résultats du devoir de Mathématiques sont disponibles', 'Il y a 4 jours', true],
    ];
}

$nonLus = 0;
foreach ($liste as $l) {
    if (!$l[4]) $nonLus++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Espace Étudiant — Notifications</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Hauteur fiable sur mobile (barre d'adresse du navigateur) */
        html, body { height: 100%; }
        body { height: 100vh; height: 100dvh; }
    </style>
</head>
<body class="bg-gray-50 flex overflow-hidden font-sans">

    <!-- SIDEBAR ÉTUDIANT -->
    <?php include '../../includes/sidebar_etudiant.php'; ?>

    <!-- CONTENU PRINCIPAL -->
    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">

        <!-- HEADER -->
        <header class="bg-white border-b border-gray-200 px-4 sm:px-6 md:px-8 py-3 md:py-4 flex justify-between items-center gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-sb-toggle aria-label="Ouvrir le menu" aria-expanded="false"
                        class="md:hidden shrink-0 w-10 h-10 flex items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 transition">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base md:text-lg font-bold text-gray-900 truncate"><?= htmlspecialchars($titrePage) ?></h1>
                    <p class="text-xs text-gray-400 truncate"><?= htmlspecialchars($descriptionPage) ?></p>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:gap-4 md:gap-6 shrink-0">
                <a href="notifications.php" class="relative text-gray-500 hover:text-gray-700 transition" aria-label="Notifications">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <?php if ($nonLus > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?= $nonLus ?></span>
                    <?php endif; ?>
                </a>

                <?php include '../../includes/profil_etudiant.php'; ?>
            </div>
        </header>

        <!-- CORPS DE PAGE -->
        <div class="flex-1 min-h-0 p-4 sm:p-6 md:p-8 overflow-y-auto overflow-x-hidden space-y-4 sm:space-y-6">

            <!-- Barre d'actions haut de liste -->
            <div class="flex flex-wrap justify-between items-center gap-x-4 gap-y-2 w-full max-w-4xl">
                <span class="text-xs font-bold text-gray-500">
                    <?= $nonLus > 0 ? $nonLus . ' non lue' . ($nonLus > 1 ? 's' : '') : 'Tout est lu' ?>
                </span>
                <button type="button" class="text-xs font-semibold text-red-600 hover:text-red-700 transition whitespace-nowrap">
                    Tout marquer comme lu
                </button>
            </div>

            <!-- Liste des notifications -->
            <div class="space-y-3 sm:space-y-4 w-full max-w-4xl">
                <?php foreach ($liste as $l):
                    [$type, $titre, $message, $temps, $lue] = $l;
                    [$couleur, $icone] = $styles[$type];
                ?>
                    <div class="bg-white border border-gray-200/80 rounded-2xl p-3 sm:p-4 shadow-sm flex items-start sm:items-center gap-3 sm:gap-4 hover:border-gray-300 transition min-w-0">

                        <!-- Icône -->
                        <div class="w-10 h-10 shrink-0 rounded-full <?= $couleur ?> flex items-center justify-center text-sm">
                            <i class="<?= $icone ?>"></i>
                        </div>

                        <!-- Texte (le temps passe sous le message sur mobile) -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 min-w-0">
                                <h3 class="font-bold text-sm text-gray-900 break-words min-w-0"><?= htmlspecialchars($titre) ?></h3>
                                <?php if (!$lue): ?>
                                    <span class="w-2 h-2 shrink-0 rounded-full bg-red-600" title="Non lue"></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5 break-words"><?= htmlspecialchars($message) ?></p>
                            <span class="sm:hidden block text-[11px] font-medium text-gray-400 mt-1.5"><?= htmlspecialchars($temps) ?></span>
                        </div>

                        <!-- Temps (à partir de sm) et suppression -->
                        <div class="flex items-center gap-3 sm:gap-4 shrink-0 text-gray-400">
                            <span class="hidden sm:block text-xs font-medium whitespace-nowrap"><?= htmlspecialchars($temps) ?></span>
                            <button type="button" aria-label="Supprimer la notification"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg hover:text-red-600 hover:bg-red-50 transition">
                                <i class="fa-regular fa-trash-can text-sm"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </main>

</body>
</html>