<?php
$pageActuelle = 'dashboard';
$titrePage = 'Tableau de bord';
require_once '../../config/db.php';

// Identifiant de l'étudiant connecté (Exemple: Mamadou Diallo)
$etudiant_id = 1;

// Initialisation des variables
$etudiant = null;
$camarades = [];

try {
    // 1. Récupération des informations de l'étudiant et de sa classe
    $stmt = $pdo->prepare("
        SELECT e.*, c.id as classe_id, c.code_classe, c.nom as nom_classe, c.capacite, f.nom as nom_filiere, n.nom as nom_niveau, f.responsable
        FROM etudiants e
        LEFT JOIN classes c ON e.classe_id = c.id
        LEFT JOIN niveaux n ON c.niveau_id = n.id
        LEFT JOIN filieres f ON n.filiere_id = f.id
        WHERE e.id = ?
    ");
    $stmt->execute([$etudiant_id]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Récupération des camarades de la même classe
    if ($etudiant && !empty($etudiant['classe_id'])) {
        $stmtCamarades = $pdo->prepare("
            SELECT id, nom, prenom, sexe, telephone
            FROM etudiants
            WHERE classe_id = ? AND id != ?
            ORDER BY nom ASC
        ");
        $stmtCamarades->execute([$etudiant['classe_id'], $etudiant_id]);
        $camarades = $stmtCamarades->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // En cas d'erreur de base de données, l'affichage utilisera les valeurs de secours (démo)
}

// Liste unique utilisée pour l'affichage et le compteur
// Format : [prénom, nom, téléphone, sexe (F/M)]
$listeCamarades = [];
if (count($camarades) > 0) {
    foreach ($camarades as $c) {
        $sexe = strtolower(trim($c['sexe'] ?? ''));
        $listeCamarades[] = [
            $c['prenom'] ?? '',
            $c['nom'] ?? '',
            $c['telephone'] ?: '+221 77 000 00 00',
            ($sexe === 'féminin' || $sexe === 'f') ? 'F' : 'M',
        ];
    }
} else {
    // Camarades de démo conformes à la maquette
    $listeCamarades = [
        ['Aminata', 'Sall', '+221 78 234 56 78', 'F'],
        ['Serigne', 'Mbaye', '+221 77 567 89 01', 'M'],
    ];
}
$nbCamarades = count($listeCamarades);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Espace Étudiant — Ma Classe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Hauteur fiable sur mobile (barre d'adresse du navigateur) */
        html, body { height: 100%; }
        body { height: 100vh; height: 100dvh; }

        /* Les grilles s'adaptent à la largeur réellement disponible (avec ou sans sidebar) :
           le nombre de colonnes change tout seul, donc aucune carte ne peut déborder. */
        .infos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr));
            gap: 0.75rem;
        }
        .camarades-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 260px), 1fr));
            gap: 0.75rem;
        }
    </style>
</head>
<body class="bg-gray-50 flex overflow-hidden font-sans">

    <!-- SIDEBAR ÉTUDIANT (animé : icônes seules, s'étire au survol) -->
    <?php include '../../includes/sidebar_etudiant.php'; ?>

    <!-- CONTENU PRINCIPAL -->
    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">

        <!-- HEADER ÉTUDIANT -->
        <header class="bg-white border-b border-gray-200 px-4 sm:px-6 md:px-8 h-16 flex justify-between items-center gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-sb-toggle aria-label="Ouvrir le menu" aria-expanded="false"
                        class="md:hidden shrink-0 w-10 h-10 flex items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 transition">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <h1 class="text-base md:text-lg font-bold text-gray-900 truncate"><?= htmlspecialchars($titrePage) ?></h1>
            </div>

            <div class="flex items-center gap-3 sm:gap-4 md:gap-6 shrink-0">
                <!-- Notifications avec Badge -->
                <a href="notifications.php" class="relative text-gray-500 hover:text-gray-700 transition">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">2</span>
                </a>

                <?php include '../../includes/profil_etudiant.php'; ?>
            </div>
        </header>

        <!-- CORPS DE PAGE -->
        <div class="flex-1 min-h-0 p-4 sm:p-6 md:p-8 overflow-y-auto overflow-x-hidden space-y-4 sm:space-y-6">

            <!-- Carte 1 : Informations de la classe -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-4 sm:p-6 shadow-sm min-w-0">
                <div class="flex justify-between items-center gap-3 pb-4 sm:pb-5 mb-4 sm:mb-5 border-b border-gray-100">
                    <h2 class="min-w-0 flex-1 text-lg sm:text-xl font-bold text-gray-900 break-words">
                        <?= htmlspecialchars($etudiant['nom_classe'] ?? 'Informatique L1 Groupe A') ?>
                    </h2>
                    <span class="shrink-0 whitespace-nowrap bg-red-50 text-red-600 font-bold px-3 py-1 rounded-lg text-xs tracking-wide">
                        <?= htmlspecialchars($etudiant['code_classe'] ?? 'INFO-L1-A') ?>
                    </span>
                </div>

                <div class="infos-grid">
                    <div class="min-w-0 bg-gray-50 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-9 h-9 shrink-0 rounded-lg bg-white border border-gray-200 text-gray-400 flex items-center justify-center">
                            <i class="fa-solid fa-users text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider">Capacité</span>
                            <span class="text-sm font-bold text-gray-900 block truncate">
                                <?= htmlspecialchars((string) ($etudiant['capacite'] ?? '35')) ?> places
                            </span>
                        </div>
                    </div>
                    <div class="min-w-0 bg-gray-50 rounded-xl p-3.5 flex items-center gap-3">
                        <div class="w-9 h-9 shrink-0 rounded-lg bg-white border border-gray-200 text-gray-400 flex items-center justify-center">
                            <i class="fa-solid fa-user-tie text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider">Responsable</span>
                            <span class="text-sm font-bold text-gray-900 block truncate">
                                <?= htmlspecialchars($etudiant['responsable'] ?? 'Dr. Amadou Diallo') ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Carte 2 : Liste des camarades de classe -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-4 sm:p-6 shadow-sm space-y-4 sm:space-y-5 min-w-0">
                <div class="flex justify-between items-center gap-3 border-b border-gray-100 pb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-1 h-4 bg-red-600 rounded-full shrink-0"></span>
                        <h3 class="font-bold text-base text-gray-900 truncate">Camarades de classe</h3>
                    </div>
                    <span class="text-xs text-gray-500 font-medium shrink-0 whitespace-nowrap bg-gray-100 px-2.5 py-1 rounded-md">
                        <?= $nbCamarades ?> camarade<?= $nbCamarades > 1 ? 's' : '' ?>
                    </span>
                </div>

                <!-- Liste des cartes camarades -->
                <div class="camarades-grid">
                    <?php foreach ($listeCamarades as $c):
                        [$prenom, $nom, $tel, $genreCode] = $c;
                        $initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
                        $bgAvatar = $genreCode === 'F' ? 'bg-emerald-600' : 'bg-cyan-600';
                    ?>
                        <div class="flex items-center justify-between gap-3 p-3.5 border border-gray-100 rounded-xl hover:border-gray-200 transition min-w-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 shrink-0 rounded-full <?= $bgAvatar ?> text-white font-bold text-xs flex items-center justify-center shadow-sm">
                                    <?= htmlspecialchars($initiales) ?>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-gray-900 truncate"><?= htmlspecialchars(trim($prenom . ' ' . $nom)) ?></h4>
                                    <p class="text-xs text-gray-400 truncate"><?= htmlspecialchars($tel) ?></p>
                                </div>
                            </div>
                            <span class="w-6 h-6 shrink-0 rounded-full bg-gray-100 text-gray-400 text-[10px] font-bold flex items-center justify-center">
                                <?= $genreCode ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </main>

</body>
</html>