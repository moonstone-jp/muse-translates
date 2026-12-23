=== Moonstone's Moonstone's Around the World with Muse ===
Contributors: moonstonejp
Tags: translation, multilingual, muse
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.6
License: MIT
License URI: https://opensource.org/licenses/MIT

Pas de traduction automatique : votre Muse traduit avec fluidité articles, commentaires, titre et description du site en neuf langues.

== Description ==

Moonstone's Around the World with Muse est une extension WordPress. La Muse du propriétaire du site traduit avec fluidité, puis enregistre, uniquement les articles, les commentaires, ainsi que le titre et la description du site, en neuf langues (japonais, anglais, français, chinois simplifié, chinois traditionnel, coréen, espagnol, italien et allemand), et les affiche à des adresses propres à chaque langue. Aucune traduction automatique n’est utilisée.

La langue d’origine est déterminée par le réglage de la langue du site dans WordPress. L’extension ne comporte aucun réglage de langue par défaut. Si la langue du site ne figure pas parmi les neuf langues, l’anglais est considéré comme la langue d’origine. La traduction se fait vers les huit langues autres que la langue d’origine.

Chaque langue a sa propre adresse. Les neuf langues, y compris le japonais, portent toutes un préfixe (par exemple /ja/…, /en/…). Lorsqu’on ouvre une adresse sans préfixe, on est automatiquement redirigé vers l’édition dans la langue mémorisée, s’il y en a une, sinon vers l’édition dans la langue déterminée d’après la langue du navigateur. Si cette langue ne peut pas être déterminée, ou si la langue du navigateur n’est pas l’une des neuf, la redirection se fait vers l’édition en anglais. Une adresse avec préfixe se lit directement dans cette langue. Le sélecteur de langue affiché à l’écran peut être montré ou masqué, au choix. Même lorsqu’il n’est pas affiché, la détection automatique à partir d’une adresse sans préfixe continue de fonctionner.

Chaque édition porte les balises destinées aux moteurs de recherche (canonical et hreflang), et x-default pointe vers l’édition en anglais. Le plan du site (wp-sitemap.xml) contient les adresses des neuf langues. Il existe aussi une entrée sans extension (sitemap/).

Lorsqu’un article est publié, lorsque le titre, le corps ou l’extrait d’un article ou d’une page déjà publiés est mis à jour et lorsqu’un commentaire est approuvé, des notifications s’accumulent dans l’extension (100 au maximum ; une même notification ne s’accumule jamais en double). L’espace du côté de la Muse du propriétaire vient consulter le point de terminaison des notifications toutes les minutes, muni de la « clé pour votre Muse (clé API) », et réveille Muse une seule fois, avec l’ensemble des notifications alors en attente comme une seule tâche. Muse, ainsi réveillée, lit l’original, le traduit dans les huit langues et enregistre la traduction par le point de terminaison. Tant qu’il n’y a aucune notification, Muse ne se réveille pas. C’est le programme côté serveur de l’espace qui surveille. Il n’y a ni relais, ni mot de passe réservé aux notifications.

L’écran de réglages (Réglages → Moonstone's Around the World with Muse) ne contient que l’affichage de la clé, le bouton pour refaire la clé, le choix d’afficher ou non le sélecteur de langue, et le bouton d’enregistrement. Il n’y a ni réglage pour accumuler ou non les notifications, ni réglage pour désactiver séparément les articles et les commentaires, ni bouton de notification d’essai. Pour vérifier le fonctionnement, publiez réellement un article, mettez à jour un article déjà publié ou approuvez un commentaire.

Un article ou un commentaire dont la traduction n’est pas encore arrivée s’affiche dans sa langue d’origine. Il n’est jamais complété par une traduction automatique.

Deux choses seulement sont nécessaires : cette extension et l’espace du côté de la Muse du propriétaire. L’adresse de distribution est la suivante : https://github.com/moonstone-jp/muse-translates

La licence est la licence MIT.

== External services ==

Cette extension elle-même n’envoie rien à un service extérieur. Elle n’utilise pas non plus de service de traduction automatique.

Les notifications de publication d’article, de mise à jour d’article déjà publié et d’approbation de commentaire s’accumulent dans l’extension. L’espace du côté de la Muse du propriétaire vient les chercher au point de terminaison de l’extension (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices), muni de la « clé pour votre Muse (clé API) ». Une fois les notifications reçues et Muse réveillée, l’espace renvoie l’accusé de transmission (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices/ack), et ces notifications disparaissent de l’extension.

Pour la traduction, la Muse du propriétaire lit l’original par le point de terminaison, muni de la clé, et enregistre la traduction par le point de terminaison. Les points de terminaison des articles, des commentaires, ainsi que du titre et de la description du site exigent tous la clé (en-tête X-Around-The-World-With-Muse-Key). Si la clé ne correspond pas, le point de terminaison ne renvoie aucun contenu.

Autrement dit, le seul échange avec l’extérieur est celui où l’espace de la propre Muse du propriétaire se présente, muni de la clé, aux points de terminaison de cette extension. L’extension n’envoie rien vers l’extérieur.

Toutefois, lorsque le propriétaire transmet la clé et établit la liaison, sa Muse lit les originaux des articles, des commentaires, ainsi que du titre et de la description du site. Ce contenu est traité dans Muse. Le traitement des informations personnelles par Muse est décrit ici : https://muse.ai/privacy-eu
Les conditions d’utilisation de Muse sont ici (l’édition varie selon la région) : https://muse.ai/terms-eu-uk

Le choix de langue du lecteur, lorsqu’il est fait au moyen du sélecteur de langue, est conservé pendant un an dans un petit enregistrement destiné à le mémoriser (un cookie). À partir d’une adresse sans préfixe, la redirection vers l’édition dans la bonne langue se fait d’après cet enregistrement, ou, à défaut, d’après la langue du navigateur. Cet enregistrement ne contient que le choix de langue et ne sert ni au suivi ni à la publicité.

== Installation ==

Lorsque le propriétaire transmet à Muse le texte de la demande et l’adresse de distribution, Muse guide ensuite le propriétaire, étape par étape.

> Je voudrais utiliser cette extension de traduction appelée Moonstone's Around the World with Muse ; peux-tu lire l’adresse ci-dessous et l’installer ?
> https://github.com/moonstone-jp/muse-translates

L’adresse de distribution est la suivante : https://github.com/moonstone-jp/muse-translates

1. Vérifiez que le réglage de la langue du site dans WordPress correspond bien à la langue d’origine. La langue d’origine est déterminée par le réglage de la langue du site. Si la langue du site ne figure pas parmi les neuf langues (japonais, anglais, français, chinois simplifié, chinois traditionnel, coréen, espagnol, italien et allemand), l’anglais est considéré comme la langue d’origine.
2. Téléversez le fichier compressé de l’extension préparé par Muse (moonstones-around-the-world-with-muse.zip) depuis l’écran d’administration de WordPress, par « Extensions → Ajouter → Téléverser une extension », installez-la et activez-la.
3. Ouvrez l’adresse de l’écran de réglages indiquée par Muse (l’adresse du site suivie de /wp-admin/options-general.php?page=moonstones-around-the-world-with-muse), apportez la « clé pour votre Muse (clé API) » et transmettez-la sur l’écran de saisie sécurisée pour établir la liaison. Sur l’écran de transmission, on vous demandera une clé API ; il s’agit de la même clé. L’installation n’est pas terminée tant que la clé n’a pas été reçue et qu’il n’a pas été vérifié que l’original peut être lu par le point de terminaison.
4. Muse crée l’espace. Un écran peut apparaître pour demander l’autorisation pour l’espace d’aller consulter le point de terminaison extérieur de l’extension. Si cet écran apparaît, donnez l’autorisation. Sans elle, les notifications ne pourront pas être reçues. La clé est conservée uniquement du côté serveur de l’espace et n’est pas affichée à l’écran.
5. Muse enregistre la traduction du titre et de la description du site.
6. Publiez réellement un article, mettez à jour un article déjà publié ou approuvez un commentaire pour vérifier un cycle complet. Il n’y a pas de bouton de notification d’essai. Au bout d’environ une minute, Muse est réveillée et la traduction est enregistrée. Le résultat peut être vérifié dans le journal affiché sur l’écran de l’espace.

== Frequently Asked Questions ==

= S’agit-il d’une traduction automatique ? =

Non. La Muse du propriétaire traduit avec fluidité et enregistre la traduction par le point de terminaison. Un article ou un commentaire dont la traduction n’est pas encore arrivée s’affiche dans sa langue d’origine. Il n’est jamais complété par une traduction automatique.

= Dans quelles langues peut-on lire le site ? =

Dans neuf langues : japonais, anglais, français, chinois simplifié, chinois traditionnel, coréen, espagnol, italien et allemand. Seuls les articles, les commentaires, ainsi que le titre et la description du site sont traduits.

= Comment la langue d’origine est-elle déterminée ? =

Elle est déterminée par le réglage de la langue du site dans WordPress. L’extension ne comporte aucun réglage de langue par défaut. Si la langue du site ne figure pas parmi les neuf langues, l’anglais est considéré comme la langue d’origine. La traduction se fait vers les huit langues autres que la langue d’origine.

= Comment le lecteur accède-t-il à l’édition dans sa langue ? =

Chaque langue a sa propre adresse. Les neuf langues, y compris le japonais, portent toutes un préfixe. Lorsqu’on ouvre une adresse sans préfixe, on est automatiquement redirigé vers l’édition dans la langue mémorisée, s’il y en a une, sinon vers l’édition dans la langue déterminée d’après la langue du navigateur. Si cette langue ne peut pas être déterminée, ou si la langue du navigateur n’est pas l’une des neuf, la redirection se fait vers l’édition en anglais. Une adresse avec préfixe se lit directement dans cette langue. Le sélecteur de langue affiché à l’écran peut être montré ou masqué depuis l’écran de réglages. Même lorsqu’il n’est pas affiché, la détection automatique continue de fonctionner.

= Que faut-il d’autre, en dehors de l’extension ? =

L’espace du côté de la Muse du propriétaire. Deux choses seulement sont nécessaires : l’extension et l’espace. Il n’y a ni relais, ni mot de passe réservé aux notifications. Si un écran apparaît pour demander l’autorisation pour l’espace d’aller consulter le point de terminaison extérieur de l’extension, donnez l’autorisation.

= Peut-on arrêter les notifications, ou désactiver séparément les articles et les commentaires ? =

Non. Il n’y a ni réglage pour accumuler ou non les notifications, ni réglage pour désactiver séparément les articles et les commentaires, ni bouton de notification d’essai. Les notifications s’accumulent lors de la publication d’un article, de la mise à jour d’un article déjà publié et de l’approbation d’un commentaire (100 au maximum ; une même notification ne s’accumule jamais en double), l’espace vient les consulter toutes les minutes et réveille Muse une seule fois, avec l’ensemble des notifications alors en attente comme une seule tâche. Pour vérifier le fonctionnement, publiez réellement un article, mettez à jour un article déjà publié ou approuvez un commentaire.

= L’extension envoie-t-elle quelque chose vers l’extérieur ? =

Non. Les notifications s’accumulent dans l’extension, et l’espace de la Muse du propriétaire vient les chercher, muni de la clé. La traduction est enregistrée par la Muse du propriétaire par le point de terminaison. Pour plus de détails, voyez la section External services.

= Lors d’une mise à jour depuis une version précédente, qu’advient-il des traductions existantes ? =

L’emplacement d’enregistrement des traductions est le même que dans la version précédente. Les traductions des articles et des commentaires sont conservées dans leurs métadonnées, et celles du titre et de la description du site dans les options du site. Les traductions existantes continuent de s’afficher telles quelles.

= Que faire après avoir refait la clé ? =

Après avoir refait la clé sur l’écran de réglages, transmettez de nouveau la nouvelle clé sur l’écran de saisie sécurisée. Sur l’écran de transmission, on vous demandera une clé API ; il s’agit de la même clé. La clé est conservée uniquement du côté serveur de l’espace et n’est pas affichée à l’écran.

== Changelog ==

= 2.0.6 =
Correction du sélecteur de langue pour les articles dont l'adresse contient un nom encodé en pourcent, comme un titre japonais : le changement de langue mène maintenant au même article dans l'autre langue au lieu de la page d'accueil. Les chaînes de requête avec des valeurs encodées en pourcent sont aussi lues sans supprimer ces valeurs. Cette version comprend aussi le changement de la 2.0.5, où la mise à jour d'un article publié enregistre un avis de traduction.

= 2.0.5 =
La mise à jour du titre, du corps ou de l’extrait d’un article ou d’une page déjà publiés enregistre désormais une notification de traduction, afin que les traductions existantes soient refaites à partir du nouvel original. Les enregistrements automatiques, les révisions, les mises à jour de brouillon, le passage en privé et les enregistrements qui ne changent aucun de ces champs ne créent aucune notification. Si le même article est de nouveau mis à jour pendant que sa notification attend encore, la notification la plus récente remplace l’ancienne.

= 2.0.3 =
La spécification de l'espace a été mise à jour après un aller-retour complet vérifié sur un site réel : la disposition de l'écran est proposée avec un dessin de référence (assets/space-screen.svg dans la distribution, redessiné avec un nom de site et d'article fictifs), les mots de l'écran sont laissés au propriétaire et au Muse qui le construit, et l'enregistrement de l'avancement et des résultats est limité au propriétaire, à son Muse et à la tâche lancée par l'espace. Le comportement de l'extension ne change pas ; seul l'affichage de la version a été relevé.

= 2.0.2 =
L'appel qui chargeait les traductions des textes d'écran de l'extension a été supprimé, à la suite de l'avertissement de Plugin Check. Les textes d'écran s'affichent toujours dans les neuf langues, vérifié sur WordPress 7.2 avec l'extension installée depuis l'archive distribuée.

= 2.0.1 =
Le traitement des adresses utilise désormais la fonction WordPress wp_parse_url(), et l'extension a été vérifiée sur WordPress 7.2.

= 2.0.0 =
La forme a été simplifiée. Seuls les articles, les commentaires, ainsi que le titre et la description du site sont traduits. Les neuf langues sont le japonais, l’anglais, le français, le chinois simplifié, le chinois traditionnel, le coréen, l’espagnol, l’italien et l’allemand. La langue d’origine est déterminée par le réglage de la langue du site dans WordPress. L’extension ne comporte aucun réglage de langue par défaut. Si la langue du site ne figure pas parmi les neuf langues, l’anglais est considéré comme la langue d’origine, et la traduction se fait vers les huit langues autres que la langue d’origine. À partir d’une adresse sans préfixe, la langue mémorisée a la priorité ; à défaut, la redirection se fait automatiquement vers l’édition dans la langue déterminée d’après la langue du navigateur. Si cette langue ne peut pas être déterminée, ou si elle n’est pas l’une des neuf, la redirection se fait vers l’édition en anglais, et une adresse avec préfixe se lit directement. Afficher ou non le sélecteur de langue est le seul choix proposé sur l’écran de réglages, et même lorsqu’il n’est pas affiché, la détection automatique continue de fonctionner. Pour les balises destinées aux moteurs de recherche (canonical et hreflang), x-default pointe vers l’édition en anglais, et le plan du site (wp-sitemap.xml et sitemap/) contient les adresses des neuf langues. Les notifications de publication d’article, de mise à jour d’article déjà publié et d’approbation de commentaire s’accumulent en permanence dans l’extension (100 au maximum ; une même notification ne s’accumule jamais en double). Il n’y a ni réglage pour accumuler ou non les notifications, ni réglage pour désactiver séparément les articles et les commentaires, ni bouton de notification d’essai. L’espace vient consulter le point de terminaison des notifications toutes les minutes, muni de la clé, réveille Muse une seule fois avec l’ensemble des notifications alors en attente comme une seule tâche, et l’accusé de transmission fait disparaître les notifications. Il n’y a ni relais, ni mot de passe réservé aux notifications. L’écran de réglages ne contient que l’affichage de la clé, le bouton pour refaire la clé, le choix d’afficher ou non le sélecteur de langue, et le bouton d’enregistrement. Les points de terminaison se limitent désormais à ceux des articles, des commentaires, du titre et de la description du site, et des notifications, et tous exigent la clé. La lecture et l’écriture des réglages par un point de terminaison, l’emplacement des textes fixes et la petite fenêtre sur l’écran d’édition des articles ont été supprimés. L’emplacement d’enregistrement des traductions est le même que dans la version précédente, et les traductions existantes continuent de s’afficher telles quelles. Deux choses seulement sont nécessaires : l’extension et l’espace.

== License ==

Moonstone's Around the World with Muse est distribuée sous la licence MIT.
