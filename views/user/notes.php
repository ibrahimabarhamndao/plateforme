<?php
$pageActuelle = 'notes';
$titrePage = 'Mes notes';
$descriptionPage = 'Consultez vos résultats académiques et moyennes';
require_once '../../config/db.php';

// Identifiant de l'étudiant connecté (Exemple: Mamadou Diallo)
$etudiant_id = 1;

// Mention et couleur du badge selon la note
function mentionPour(float $val): array
{
    if ($val >= 16) return ['Très bien', 'bg-emerald-50 text-emerald-600'];
    if ($val >= 14) return ['Bien', 'bg-blue-50 text-blue-600'];
    if ($val >= 12) return ['Assez bien', 'bg-amber-50 text-amber-600'];
    return ['Passable', 'bg-gray-100 text-gray-500'];
}

$notes = [];
try {
    // Récupération des notes de l'étudiant depuis la base de données
    $stmt = $pdo->prepare("
        SELECT n.*, mat.nom as nom_matiere, mat.coefficient, p.nom as nom_prof
        FROM notes n
        JOIN matieres mat ON n.matiere_id = mat.id
        LEFT JOIN professeurs p ON mat.professeur_id = p.id
        WHERE n.etudiant_id = ?
    ");
    $stmt->execute([$etudiant_id]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table vide ou absente : on utilise les données de démonstration
}

// Liste unique des lignes, utilisée par le tableau ET par les cartes
// Format : [matière, enseignant, coefficient, note]
$lignes = [];
if (count($notes) > 0) {
    foreach ($notes as $n) {
        $lignes[] = [
            $n['nom_matiere'],
            $n['nom_prof'] ?? 'Non assigné',
            (float) $n['coefficient'],
            (float) $n['valeur'],
        ];
    }
} else {
    $lignes = [
        ['Algorithmique', 'Dr. Pouye', 3, 14.5],
        ['Base de données', 'Dr. Diallo', 3, 16.0],
        ['Réseaux informatiques', 'Dr. Ndiaye', 2, 13.0],
        ['Mathématiques', 'Dr. Fall', 2, 11.5],
        ['Programmation Web', 'Dr. Diouf', 1, 17.5],
        ['Anglais Technique', 'Dr. Gueye', 3, 15.0],
    ];
}

// Statistiques calculées à partir des mêmes lignes
$totalPoints = 0;
$totalCoeff = 0;
$maxNote = 0;
foreach ($lignes as $l) {
    $totalPoints += $l[3] * $l[2];
    $totalCoeff += $l[2];
    if ($l[3] > $maxNote) $maxNote = $l[3];
}
$stats = [
    'moyenne_generale' => $totalCoeff > 0 ? number_format($totalPoints / $totalCoeff, 2, '.', '') : '0.00',
    'total_matieres'   => count($lignes),
    'meilleure_note'   => number_format($maxNote, 1, '.', '') . '/20',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Espace Étudiant — Mes Notes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Hauteur fiable sur mobile (barre d'adresse du navigateur) */
        html, body { height: 100%; }
        body { height: 100vh; height: 100dvh; }

        /* Grille de cartes : le nombre de colonnes s'adapte à la largeur disponible,
           donc aucune carte ne peut déborder, avec ou sans sidebar. */
        .notes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr));
            gap: 0.75rem;
        }

        /* Sur grand écran (lg+), le bouton "Cartes" remplace le tableau par la grille de cartes.
           Sur mobile/tablette, les cartes restent affichées en permanence. */
        @media (min-width: 1024px) {
            body[data-view="cards"] #view-table { display: none; }
            body[data-view="cards"] #view-cards { display: grid; }
        }
    </style>
</head>
<body class="bg-gray-50 flex overflow-hidden font-sans" data-view="table">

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
                <a href="notifications.php" class="relative text-gray-500 hover:text-gray-700 transition">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">2</span>
                </a>

                <?php include '../../includes/profil_etudiant.php'; ?>
            </div>
        </header>

        <!-- CORPS DE PAGE -->
        <div class="flex-1 min-h-0 p-4 sm:p-6 md:p-8 overflow-y-auto overflow-x-hidden space-y-4 sm:space-y-6">

            <!-- Statistiques : 1 carte pleine largeur + 2 côte à côte sur mobile, 3 colonnes dès sm -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4 md:gap-6">
                <!-- Carte 1 : Moyenne générale -->
                <div class="col-span-2 sm:col-span-1 min-w-0 bg-red-600 rounded-2xl p-4 sm:p-5 xl:p-6 text-white shadow-sm flex flex-col justify-between">
                    <div class="text-2xl xl:text-3xl font-extrabold tracking-tight truncate"><?= htmlspecialchars($stats['moyenne_generale']) ?></div>
                    <div class="text-[11px] sm:text-xs font-medium text-red-100 uppercase tracking-wider mt-2">Moyenne / 20</div>
                </div>

                <!-- Carte 2 : Total matières -->
                <div class="min-w-0 bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 xl:p-6 shadow-sm flex flex-col justify-between">
                    <div class="text-2xl xl:text-3xl font-extrabold text-gray-900 truncate"><?= (int) $stats['total_matieres'] ?></div>
                    <div class="text-[11px] sm:text-xs font-medium text-gray-400 uppercase tracking-wider mt-2">Matières</div>
                </div>

                <!-- Carte 3 : Meilleure note -->
                <div class="min-w-0 bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 xl:p-6 shadow-sm flex flex-col justify-between">
                    <div class="text-2xl xl:text-3xl font-extrabold text-emerald-600 truncate"><?= htmlspecialchars($stats['meilleure_note']) ?></div>
                    <div class="text-[11px] sm:text-xs font-medium text-gray-400 uppercase tracking-wider mt-2">Meilleure note</div>
                </div>
            </div>

            <!-- Conteneur des notes -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-4 sm:p-6 shadow-sm space-y-4 sm:space-y-6 min-w-0">

                <!-- Boutons de mode d'affichage (grand écran uniquement) -->
                <div class="hidden lg:flex justify-end">
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-1 flex text-xs font-medium">
                        <button id="btn-table" type="button" onclick="setView('table')" class="px-3 py-1.5 bg-red-50 text-red-600 rounded-md shadow-sm flex items-center space-x-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-table"></i>
                            <span>Tableau</span>
                        </button>
                        <button id="btn-cards" type="button" onclick="setView('cards')" class="px-3 py-1.5 text-gray-500 hover:text-gray-800 rounded-md flex items-center space-x-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-border-all"></i>
                            <span>Cartes</span>
                        </button>
                    </div>
                </div>

                <!-- Vue cartes (mobile et tablette, ou bouton "Cartes" sur grand écran) -->
                <div id="view-cards" class="notes-grid lg:hidden">
                    <?php foreach ($lignes as $l):
                        [$mention, $badge] = mentionPour($l[3]);
                    ?>
                        <div class="min-w-0 border border-gray-100 rounded-xl p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-gray-900 break-words"><?= htmlspecialchars($l[0]) ?></h4>
                                    <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($l[1]) ?></p>
                                </div>
                                <span class="text-lg font-extrabold text-gray-900 shrink-0 whitespace-nowrap"><?= number_format($l[3], 1, '.', '') ?><span class="text-xs font-medium text-gray-400">/20</span></span>
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-3 text-xs">
                                <span class="text-gray-400">Coef. <?= htmlspecialchars((string) $l[2]) ?></span>
                                <span class="<?= $badge ?> px-2.5 py-1 rounded-md font-medium text-[11px] whitespace-nowrap"><?= $mention ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Vue tableau : défile à l'intérieur de son conteneur si l'espace manque -->
                <div id="view-table" class="hidden lg:block overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left border-collapse">
                        <thead>
                            <tr class="text-gray-400 text-[11px] uppercase tracking-wider border-b border-gray-100">
                                <th class="py-3 px-4 font-semibold whitespace-nowrap">MATIÈRE</th>
                                <th class="py-3 px-4 font-semibold whitespace-nowrap">ENSEIGNANT</th>
                                <th class="py-3 px-4 font-semibold whitespace-nowrap">COEF.</th>
                                <th class="py-3 px-4 font-semibold whitespace-nowrap">NOTE /20</th>
                                <th class="py-3 px-4 font-semibold whitespace-nowrap">MENTION</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs text-gray-600">
                            <?php foreach ($lignes as $l):
                                [$mention, $badge] = mentionPour($l[3]);
                            ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="py-4 px-4 font-bold text-gray-900"><?= htmlspecialchars($l[0]) ?></td>
                                <td class="py-4 px-4 text-gray-500 whitespace-nowrap"><?= htmlspecialchars($l[1]) ?></td>
                                <td class="py-4 px-4 text-gray-600 font-medium"><?= htmlspecialchars((string) $l[2]) ?></td>
                                <td class="py-4 px-4 font-extrabold text-gray-900"><?= number_format($l[3], 1, '.', '') ?></td>
                                <td class="py-4 px-4">
                                    <span class="<?= $badge ?> px-2.5 py-1 rounded-md font-medium text-[11px] whitespace-nowrap"><?= $mention ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
    </main>

    <script>
        // Bascule entre la vue Tableau et la vue Cartes (boutons visibles sur grand écran)
        function setView(mode) {
            const isTable = mode === 'table';
            document.body.dataset.view = mode;

            const active = ['bg-red-50', 'text-red-600', 'shadow-sm'];
            const inactive = ['text-gray-500', 'hover:text-gray-800'];
            const btnTable = document.getElementById('btn-table');
            const btnCards = document.getElementById('btn-cards');

            [[btnTable, isTable], [btnCards, !isTable]].forEach(([btn, on]) => {
                active.forEach(c => btn.classList.toggle(c, on));
                inactive.forEach(c => btn.classList.toggle(c, !on));
            });

            try { localStorage.setItem('notes_view', mode); } catch (e) {}
        }

        // Restaure le dernier mode choisi
        document.addEventListener('DOMContentLoaded', () => {
            let saved = null;
            try { saved = localStorage.getItem('notes_view'); } catch (e) {}
            if (saved === 'cards') setView('cards');
        });
    </script>

</body>
</html>