<?php
$pageActuelle = 'notes';
$titrePage = 'Mes notes';
$descriptionPage = 'Consultez vos résultats académiques et moyennes';
require_once '../../config/db.php';

// Identifiant de l'étudiant connecté (Exemple: Mamadou Diallo)
$etudiant_id = 1; 

$notes = [];
$stats = ['moyenne_generale' => 14.86, 'total_matieres' => 6, 'meilleure_note' => '17.5/20'];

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

    // Calculs dynamiques si des notes existent
    if (count($notes) > 0) {
        $totalPoints = 0;
        $totalCoeff = 0;
        $maxNote = 0;

        foreach ($notes as $note) {
            $totalPoints += ($note['valeur'] * $note['coefficient']);
            $totalCoeff += $note['coefficient'];
            if ($note['valeur'] > $maxNote) {
                $maxNote = $note['valeur'];
            }
        }

        if ($totalCoeff > 0) {
            $stats['moyenne_generale'] = round($totalPoints / $totalCoeff, 2);
        }
        $stats['total_matieres'] = count($notes);
        $stats['meilleure_note'] = $maxNote . '/20';
    }
} catch (PDOException $e) {
    // Utilisation des valeurs par défaut de la maquette en cas de table vide
}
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
        /* Sur grand écran (lg+), le bouton "Cartes" remplace le tableau par la grille de cartes.
           Sur mobile/tablette, les cartes restent affichées en permanence. */
        @media (min-width: 1024px) {
            body[data-view="cards"] #view-table { display: none; }
            body[data-view="cards"] #view-cards { display: grid; }
        }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans" data-view="table">

    <!-- SIDEBAR ÉTUDIANT -->
 <?php include '../../includes/sidebar_etudiant.php'; ?>

    <!-- CONTENU PRINCIPAL -->
    <main class="flex-1 min-w-0 flex flex-col h-screen overflow-hidden">
        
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

            <div class="flex items-center gap-4 md:gap-6 shrink-0">
                <a href="notifications.php" class="relative text-gray-500 hover:text-gray-700 transition">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">2</span>
                </a>

                <?php include '../../includes/profil_etudiant.php'; ?>
            </div>
        </header>

        <!-- CORPS DE PAGE -->
        <div class="flex-1 p-4 sm:p-6 md:p-8 overflow-y-auto space-y-6">
            
            <!-- Statistiques / Cartes du Haut -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 md:gap-6">
                <!-- Carte 1 : Moyenne générale -->
                <div class="bg-red-600 rounded-2xl p-6 text-white shadow-sm flex flex-col justify-between">
                    <div class="text-3xl font-extrabold tracking-tight"><?= $stats['moyenne_generale'] ?></div>
                    <div class="text-xs font-medium text-red-100 uppercase tracking-wider mt-2">Moyenne / 20</div>
                </div>

                <!-- Carte 2 : Total matières -->
                <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs flex flex-col justify-between">
                    <div class="text-3xl font-extrabold text-gray-900"><?= $stats['total_matieres'] ?></div>
                    <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mt-2">Matières</div>
                </div>

                <!-- Carte 3 : Meilleure note -->
                <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-2xs flex flex-col justify-between">
                    <div class="text-3xl font-extrabold text-emerald-600"><?= $stats['meilleure_note'] ?></div>
                    <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mt-2">Meilleure note</div>
                </div>
            </div>

            <!-- Conteneur Tableau des Notes -->
            <div class="bg-white rounded-2xl border border-gray-200/80 p-6 shadow-2xs space-y-6">
                
                <!-- Boutons de mode d'affichage -->
                <div class="hidden lg:flex justify-end">
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-1 flex text-xs font-medium">
                        <button id="btn-table" type="button" onclick="setView('table')" class="px-3 py-1.5 bg-red-50 text-red-600 rounded-md shadow-2xs flex items-center space-x-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-table"></i>
                            <span>Tableau</span>
                        </button>
                        <button id="btn-cards" type="button" onclick="setView('cards')" class="px-3 py-1.5 text-gray-500 hover:text-gray-800 rounded-md flex items-center space-x-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-border-all"></i>
                            <span>Cartes</span>
                        </button>
                    </div>
                </div>

                <!-- Vue cartes (téléphone et tablette, ou bouton "Cartes" sur grand écran) -->
                <?php
                $cartesNotes = [];
                if (count($notes) > 0) {
                    foreach ($notes as $n) {
                        $val = $n['valeur'];
                        if ($val >= 16) { $mention = 'Très bien'; $badgeColor = 'bg-emerald-50 text-emerald-600'; }
                        elseif ($val >= 14) { $mention = 'Bien'; $badgeColor = 'bg-blue-50 text-blue-600'; }
                        elseif ($val >= 12) { $mention = 'Assez bien'; $badgeColor = 'bg-amber-50 text-amber-600'; }
                        else { $mention = 'Passable'; $badgeColor = 'bg-gray-100 text-gray-500'; }
                        $cartesNotes[] = [$n['nom_matiere'], $n['nom_prof'] ?? 'Dr. Diallo', $n['coefficient'], $val, $mention, $badgeColor];
                    }
                } else {
                    // Données de démonstration (identiques au tableau)
                    $cartesNotes = [
                        ['Algorithmique', 'Dr. Diallo', '3', '14.5', 'Bien', 'bg-blue-50 text-blue-600'],
                        ['Base de données', 'Dr. Diallo', '3', '16.0', 'Très bien', 'bg-emerald-50 text-emerald-600'],
                        ['Réseaux informatiques', 'Dr. Diallo', '2', '13.0', 'Assez bien', 'bg-amber-50 text-amber-600'],
                        ['Mathématiques', 'Dr. Diallo', '2', '11.5', 'Passable', 'bg-gray-100 text-gray-500'],
                        ['Programmation Web', 'Dr. Diallo', '1', '17.5', 'Très bien', 'bg-emerald-50 text-emerald-600'],
                        ['Anglais Technique', 'Dr. Diallo', '3', '15.0', 'Bien', 'bg-blue-50 text-blue-600'],
                    ];
                }
                ?>
                <div id="view-cards" class="lg:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($cartesNotes as $cn): ?>
                        <div class="border border-gray-100 rounded-xl p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-gray-900"><?= htmlspecialchars($cn[0]) ?></h4>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($cn[1]) ?></p>
                                </div>
                                <span class="text-lg font-extrabold text-gray-900 shrink-0"><?= htmlspecialchars($cn[3]) ?><span class="text-xs font-medium text-gray-400">/20</span></span>
                            </div>
                            <div class="flex items-center justify-between mt-3 text-xs">
                                <span class="text-gray-400">Coef. <?= htmlspecialchars($cn[2]) ?></span>
                                <span class="<?= $cn[5] ?> px-2.5 py-1 rounded-md font-medium text-[11px]"><?= htmlspecialchars($cn[4]) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Vue tableau -->
                <div id="view-table" class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-gray-400 text-[11px] uppercase tracking-wider border-b border-gray-100">
                                <th class="py-3 px-4 font-semibold">MATIÈRE</th>
                                <th class="py-3 px-4 font-semibold">ENSEIGNANT</th>
                                <th class="py-3 px-4 font-semibold">COEF.</th>
                                <th class="py-3 px-4 font-semibold">NOTE /20</th>
                                <th class="py-3 px-4 font-semibold">MENTION</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs text-gray-600">
                            <?php if (count($notes) > 0): ?>
                                <?php foreach ($notes as $n): 
                                    $val = $n['valeur'];
                                    // Attribution dynamique des mentions selon la note
                                    if ($val >= 16) { $mention = 'Très bien'; $badgeColor = 'bg-emerald-50 text-emerald-600'; }
                                    elseif ($val >= 14) { $mention = 'Bien'; $badgeColor = 'bg-blue-50 text-blue-600'; }
                                    elseif ($val >= 12) { $mention = 'Assez bien'; $badgeColor = 'bg-amber-50 text-amber-600'; }
                                    else { $mention = 'Passable'; $badgeColor = 'bg-gray-100 text-gray-500'; }
                                ?>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900"><?= htmlspecialchars($n['nom_matiere']) ?></td>
                                    <td class="py-4 px-4 text-gray-500"><?= htmlspecialchars($n['nom_prof'] ?? 'Dr. Diallo') ?></td>
                                    <td class="py-4 px-4 text-gray-600 font-medium"><?= htmlspecialchars($n['coefficient']) ?></td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900"><?= htmlspecialchars($val) ?></td>
                                    <td class="py-4 px-4">
                                        <span class="<?= $badgeColor ?> px-2.5 py-1 rounded-md font-medium text-[11px]">
                                            <?= $mention ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- Données de démonstration fidèles à la maquette -->
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Algorithmique</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Pouye</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">3</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">14.5</td>
                                    <td class="py-4 px-4"><span class="bg-blue-50 text-blue-600 px-2.5 py-1 rounded-md font-medium text-[11px]">Bien</span></td>
                                </tr>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Base de données</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Diallo</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">3</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">16.0</td>
                                    <td class="py-4 px-4"><span class="bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-md font-medium text-[11px]">Très bien</span></td>
                                </tr>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Réseaux informatiques</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Ndiaye</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">2</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">13.0</td>
                                    <td class="py-4 px-4"><span class="bg-amber-50 text-amber-600 px-2.5 py-1 rounded-md font-medium text-[11px]">Assez bien</span></td>
                                </tr>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Mathématiques</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Fall</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">2</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">11.5</td>
                                    <td class="py-4 px-4"><span class="bg-gray-100 text-gray-500 px-2.5 py-1 rounded-md font-medium text-[11px]">Passable</span></td>
                                </tr>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Programmation Web</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Diouf</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">1</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">17.5</td>
                                    <td class="py-4 px-4"><span class="bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-md font-medium text-[11px]">Très bien</span></td>
                                </tr>
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-4 font-bold text-gray-900">Anglais Technique</td>
                                    <td class="py-4 px-4 text-gray-500">Dr. Gueye</td>
                                    <td class="py-4 px-4 text-gray-600 font-medium">3</td>
                                    <td class="py-4 px-4 font-extrabold text-gray-900">15.0</td>
                                    <td class="py-4 px-4"><span class="bg-blue-50 text-blue-600 px-2.5 py-1 rounded-md font-medium text-[11px]">Bien</span></td>
                                </tr>
                            <?php endif; ?>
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

            const active = ['bg-red-50', 'text-red-600', 'shadow-2xs'];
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