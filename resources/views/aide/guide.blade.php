<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Guide utilisateur - CRSN Tasks</title>
	@vite(['resources/css/app.css', 'resources/js/app.js'])
	<style>
		.guide-content h2 {
			margin-bottom: 1.25rem;
		}

		.guide-content h3 {
			margin: 1.75rem 0 0.75rem;
			padding-bottom: 0.4rem;
			border-bottom: 1px solid #dee2e6;
			font-weight: 600;
		}

		.guide-content h2 + h3 {
			margin-top: 0.75rem;
		}

		.guide-content p {
			margin-bottom: 0.85rem;
			line-height: 1.7;
		}

		.guide-content ol,
		.guide-content ul {
			margin-bottom: 1rem;
			padding-left: 1.5rem;
		}

		.guide-content li + li {
			margin-top: 0.4rem;
		}

		.guide-content h2,
		.guide-content h3 {
			scroll-margin-top: 1rem;
		}

		.guide-search-results a {
			display: block;
			padding: 0.65rem 0.8rem;
			color: #166534;
			text-decoration: none;
			border-top: 1px solid #e5e7eb;
		}

		.guide-search-results a:hover,
		.guide-search-results a:focus {
			background: #f0fdf4;
			text-decoration: underline;
		}
	</style>
</head>
<body class="bg-light">
<main class="container py-4 guide-content">
	<div class="mb-4">
		<a href="/" class="btn btn-outline-success">&larr; Retour</a>
	</div>

	<header class="mb-5">
		<h1 class="text-danger">Guide d'utilisation de CRSN Tasks</h1>
		<p class="lead mb-1">Guide utilisateur</p>
		<p>Plateforme de gestion et de suivi des tâches et des activités du Centre de Recherche en Santé de Nouna (CRSN).</p>
	</header>

	<section class="mb-5" aria-labelledby="guide-search-title">
		<label id="guide-search-title" for="guide-search" class="form-label fw-bold">
			Rechercher une partie du guide
		</label>
		<input
			id="guide-search"
			type="search"
			class="form-control"
			placeholder="Ex. livrable rejeté, créer un compte, progression..."
			autocomplete="off"
			aria-controls="guide-search-results"
		>
		<p class="mt-2 text-muted small">Saisissez un ou plusieurs mots du titre ou du contenu. Chaque mot doit apparaître dans la partie recherchée ; les accents et l'ordre des mots ne sont pas importants. Choisissez un résultat pour y accéder.</p>
		<div id="guide-search-results" class="guide-search-results rounded border bg-white" role="status" aria-live="polite" hidden></div>
		<p id="guide-search-empty" class="mt-2 text-muted" hidden>Aucune partie du guide ne correspond à cette recherche.</p>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">I. Présentation de l'application</h2>
		<p>CRSN Tasks facilite la gestion des tâches et des activités au sein du Centre de Recherche en Santé de Nouna. Les membres d'une équipe peuvent recevoir des tâches, déposer un fichier ou un commentaire comme livrable et suivre leur progression. Les managers et les administrateurs disposent d'outils de supervision et de validation.</p>
		<p>L'application propose trois profils : <strong>Membre</strong>, <strong>Manager</strong> et <strong>Administrateur</strong>. Les principales fonctionnalités sont :</p>
		<ul>
			<li>la création et l'attribution de tâches ;</li>
			<li>le dépôt de livrables ;</li>
			<li>le suivi de la progression des tâches ;</li>
			<li>la soumission d'un document ou d'un commentaire comme livrable ;</li>
			<li>la validation ou le rejet des livrables.</li>
		</ul>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">II. Gestion des identités et des accès</h2>

		<h3>1. Créer un compte</h3>
		<ol>
			<li>Ouvrez CRSN Tasks.</li>
			<li>Sur l'écran d'accueil, choisissez <strong>Inscription</strong>.</li>
			<li>Renseignez votre nom complet, votre adresse e-mail, votre numero de telephone, choisissez votre canal de notifications et votre mot de passe.</li>
			<li>Confirmez votre mot de passe, puis choisissez <strong>S'inscrire</strong>.</li>
		</ol>
		<p>Après l'inscription, votre compte reste inactif jusqu'à son activation par un administrateur. Selon l'organisation retenue, la création des comptes peut être réservée à l'administrateur, qui communiquera alors les identifiants aux membres.</p>

		<h3>2. Activer son compte</h3>
		<p>L'administrateur doit activer votre compte avant votre première connexion. Un e-mail vous informe lorsque le compte est activé.</p>

		<h3>3. Se connecter</h3>
		<ol>
			<li>Ouvrez le menu (icône à trois barres), puis choisissez <strong>Connexion</strong>.</li>
			<li>Saisissez votre adresse e-mail et votre mot de passe.</li>
			<li>Choisissez <strong>Se connecter</strong>.</li>
		</ol>
		<p>En cas d'oubli du mot de passe, utilisez le lien <strong>Mot de passe oublié</strong> pour recevoir un e-mail de réinitialisation. Ouvrez le lien reçu, saisissez votre nouveau mot de passe et confirmez-le. Vous pouvez également contacter l'administrateur pour demander une modification de votre mot de passe.</p>
		<p>Après la connexion, vous accédez à un tableau de bord adapté à votre rôle : Membre, Manager ou Administrateur.</p>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">III. Fonctionnalités pour les membres</h2>

		<h3>1. Consulter ses tâches</h3>
		<ol>
			<li>Depuis le tableau de bord, ouvrez l'onglet <strong>Mes tâches</strong>.</li>
			<li>Consultez les tâches qui vous sont attribuées et leurs informations : identifiant, plan de travail associé, description, priorité, nombre de livrables prévus, statut, date d'affectation (début d'exécution) et date de fin d'exécution.</li>
		</ol>
		<p>Utilisez les options disponibles en haut de la liste pour filtrer ou trier les tâches, par exemple par échéance, statut ou priorité.</p>

		<h3>2. Déposer un livrable</h3>
		<ol>
			<li>Ouvrez le menu <strong>Livrables</strong>, puis choisissez <strong>Nouveau livrable</strong>.</li>
			<li>Sélectionnez la tâche concernée, puis choisissez un fichier (PDF, Word ou Excel) ou un commentaire simple.</li>
			<li>Importez le fichier choisi ou saisissez le commentaire décrivant le travail effectué.</li>
			<li>Choisissez <strong>Soumettre</strong>.</li>
		</ol>
		<p>Le livrable est transmis au manager pour examen. Son statut passe à <strong>Soumis</strong>. Vous serez informé de sa validation ou de son rejet.</p>

		<h3>3. Consulter et télécharger l'historique des livrables</h3>
		<ol>
			<li>Ouvrez le menu <strong>Historique</strong>, puis choisissez <strong>Historique de livrables</strong>.</li>
			<li>Consultez les versions successives, leur statut, leur date de soumission et, si elles ont été traitées, leur date de validation ou de rejet.</li>
			<li>Choisissez <strong>Télécharger</strong> pour récupérer un fichier ou un commentaire au format texte.</li>
		</ol>
		<p>Les versions rejetées restent consultables après l'envoi d'une correction. Les membres voient uniquement leurs propres livrables ; les managers et les administrateurs peuvent consulter ceux de tous les utilisateurs.</p>

		<h3>4. Consulter l'historique de ses affectations</h3>
		<p>Dans le menu <strong>Historique</strong>, choisissez <strong>Historique des affectations</strong>. Vous pouvez consulter les tâches qui vous ont été attribuées, retirées ou réattribuées. Les membres voient uniquement les événements concernant leurs propres affectations.</p>

		<h3>5. Consulter sa progression</h3>
		<ol>
			<li>Ouvrez le menu <strong>Progression</strong>.</li>
			<li>Repérez la tâche concernée dans la liste.</li>
			<li>Choisissez <strong>Consulter ma progression</strong> sur la ligne de cette tâche.</li>
			<li>Consultez le pourcentage de livrables validés pour cette tâche.</li>
		</ol>
		<p>La progression est calculée à partir des livrables validés par rapport au nombre prévu pour la tâche. Elle prend en compte les fichiers et les commentaires soumis comme livrables.</p>

		<h3>6. Corriger un livrable rejeté</h3>
		<ol>
			<li>Ouvrez le menu <strong>Livrables</strong> et consultez le statut de vos livrables.</li>
			<li>Repérez le livrable rejeté et lisez le commentaire associé.</li>
			<li>Choisissez <strong>Remplacer le livrable</strong>, puis téléversez la version corrigée.</li>
			<li>Choisissez <strong>Soumettre</strong>.</li>
		</ol>
		<p>Le livrable corrigé est renvoyé pour examen.</p>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">IV. Fonctionnalités pour les managers et les administrateurs</h2>

		<h3>1. Suivre la progression</h3>
		<ol>
			<li>Depuis le tableau de bord, ouvrez <strong>Affectations</strong>, puis <strong>Progression</strong> (ou l'icône de graphique associée).</li>
			<li>Consultez l'indicateur visuel, présenté sous forme de barre ou de pourcentage, qui estime l'avancement des tâches à partir des livrables.</li>
			<li>Ouvrez le détail d'une tâche pour voir les étapes validées et celles qui restent à accomplir.</li>
		</ol>
		<p>Cette vue permet au manager ou à l'administrateur de superviser l'avancement de l'équipe.</p>

		<h3>2. Rôle commun du manager et de l'administrateur</h3>
		<p>Le manager et l'administrateur peuvent :</p>
		<ul>
			<li>créer et attribuer des tâches aux membres de leur équipe ;</li>
			<li>consulter la progression de l'équipe ;</li>
			<li>examiner, valider ou rejeter les fichiers et commentaires soumis comme livrables ;</li>
			<li>ajouter un commentaire explicatif en cas de rejet ;</li>
			<li>générer des synthèses de l'avancement des tâches de l'équipe.</li>
		</ul>

		<h3>3. Contrôler les affectations de tâches</h3>
		<ol>
			<li>Ouvrez le menu <strong>Historique</strong>, puis <strong>Historique des affectations</strong>.</li>
			<li>Consultez le numéro, la date d'affectation et la date de fin d'exécution de chaque attribution, ainsi que la tâche, l'utilisateur concerné et la personne qui a effectué l'action. Le numéro augmente lorsqu'une tâche est de nouveau affectée après un retrait.</li>
			<li>Pour une réattribution, comparez l'ancien et le nouvel utilisateur indiqués sur la ligne. Les événements de retrait restent également dans l'historique.</li>
		</ol>
		<p>Les managers et les administrateurs voient l'historique de toutes les affectations. Les actions antérieures à l'activation de cet historique ne peuvent pas être reconstituées.</p>

		<h3>4. Vérifier les délais de traitement des livrables</h3>
		<ol>
			<li>Dans le menu <strong>Historique</strong>, ouvrez <strong>Historique de livrables</strong>.</li>
			<li>Repérez la tâche et l'utilÍÍisateur, puis comparez la <strong>Date de soumission</strong> à la <strong>Date de validation / rejet</strong>.</li>
			<li>Utilisez les versions et les statuts pour repérer les livrables en attente, rejetés puis corrigés, ou validés.</li>
		</ol>
		<p>Une date « — » signifie qu'aucune validation ou aucun rejet n'a encore été enregistré pour cette version. Pour les anciennes versions déjà traitées, la date affichée peut correspondre à la dernière mise à jour disponible.</p>

		<h3>5. Rôle spécifique de l'administrateur</h3>
		<p>L'administrateur dispose des droits les plus étendus. Il peut :</p>
		<ul>
			<li>gérer les comptes utilisateurs : création, activation et suspension ;</li>
			<li>attribuer les rôles Membre, Manager ou Administrateur.</li>
		</ul>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">V. Questions fréquentes</h2>

		<h3>Je n'ai pas reçu l'e-mail d'activation. Que faire ?</h3>
		<p>Vérifiez votre dossier de courriers indésirables. Si le problème persiste, contactez l'assistance ou l'administrateur.</p>

		<h3>J'ai oublié mon mot de passe. Comment le récupérer ?</h3>
		<p>Utilisez le lien <strong>Mot de passe oublié</strong> pour recevoir un e-mail de réinitialisation. Vous pouvez également contacter l'administrateur.</p>

		<h3>Pourquoi mon livrable a-t-il été rejeté ?</h3>
		<p>Consultez le commentaire du manager associé au livrable : il précise les corrections attendues.</p>

		<h3>Comment savoir si mon compte a été activé ?</h3>
		<p>Vous recevrez un e-mail de confirmation lorsque votre compte sera activé. Vous pourrez alors vous connecter.</p>
	</section>

	<section class="mb-5">
		<h2 class="text-uppercase fw-bold">VI. Contact et assistance</h2>
		<p>Pour toute question ou difficulté lors de l'utilisation de CRSN Tasks :</p>
		<ul>
			<li>ouvrez le menu <strong>Aide</strong>, puis le <strong>Guide utilisateur</strong> ;</li>
			<li>contactez votre manager ou l'administrateur pour toute question concernant vos droits d'accès ou l'attribution de vos tâches.</li>
		</ul>
	</section>

	<footer class="border-top pt-3">
		<p class="mb-0">Guide utilisateur — CRSN Tasks</p>
	</footer>
</main>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const searchInput = document.getElementById('guide-search');
		const results = document.getElementById('guide-search-results');
		const emptyMessage = document.getElementById('guide-search-empty');
		const headings = Array.from(document.querySelectorAll('.guide-content h2, .guide-content h3'));

		headings.forEach(function (heading, index) {
			if (!heading.id) {
				heading.id = 'guide-section-' + (index + 1);
			}
		});

		const parts = headings.map(function (heading) {
			let content = heading.textContent;

			if (heading.tagName === 'H2') {
				const section = heading.closest('section');
				content = section ? section.textContent : content;
			} else {
				let sibling = heading.nextElementSibling;
				while (sibling && sibling.tagName !== 'H2' && sibling.tagName !== 'H3') {
					content += ' ' + sibling.textContent;
					sibling = sibling.nextElementSibling;
				}
			}

			return { heading: heading, content: content };
		});

		const normalize = function (text) {
			return text
				.normalize('NFD')
				.replace(/[\u0300-\u036f]/g, '')
				.toLocaleLowerCase('fr');
		};

		searchInput.addEventListener('input', function () {
			const terms = normalize(searchInput.value.trim())
				.split(/\s+/)
				.filter(Boolean);
			results.replaceChildren();

			if (terms.length === 0) {
				results.hidden = true;
				emptyMessage.hidden = true;
				return;
			}

			const matches = parts.filter(function (part) {
				const content = normalize(part.content);
				return terms.every(function (term) {
					return content.includes(term);
				});
			});
			const matchingSubsections = new Set(matches
				.filter(function (part) {
					return part.heading.tagName === 'H3';
				})
				.map(function (part) {
					return part.heading.closest('section');
				}));
			const filteredMatches = matches.filter(function (part) {
				return part.heading.tagName !== 'H2'
					|| !matchingSubsections.has(part.heading.closest('section'));
			});

			filteredMatches.forEach(function (part) {
				const link = document.createElement('a');
				link.href = '#' + part.heading.id;
				link.textContent = part.heading.textContent.trim();
				results.appendChild(link);
			});

			results.hidden = filteredMatches.length === 0;
			emptyMessage.hidden = filteredMatches.length > 0;
		});
	});
</script>
</body>
</html>