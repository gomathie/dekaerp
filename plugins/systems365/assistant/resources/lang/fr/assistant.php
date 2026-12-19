<?php

return [
    'navigation' => [
        'group' => 'Deka AI',
    ],

    'panel' => [
        'button'             => 'Deka AI',
        'greeting'           => 'Bonjour, je suis Deka AI, votre assistant DEKA.',
        'heading'            => 'Deka AI',
        'description'        => 'Questions sur l\'utilisation de DEKA, avec des réponses tirées du guide.',
        'try'                => 'Essayez l\'une de ces questions, ou posez la vôtre :',
        'placeholder'        => 'Posez une question sur DEKA',
        'send'               => 'Envoyer',
        'thinking'           => 'Recherche dans le guide…',
        'sources'            => 'D\'après',
        'helpful'            => 'Utile',
        'not-helpful'        => 'Pas utile',
        'thanks'             => 'Merci pour votre avis.',
        'failed'             => 'Deka AI n\'a pas pu répondre pour le moment. Réessayez dans un instant, ou ouvrez l\'aide.',
        'failed-with-guide'  => 'Deka AI n\'a pas pu joindre son service d\'IA pour le moment. Ces articles du guide correspondent à votre question.',
        'failed-with-answer' => 'Deka AI n\'a pas pu joindre son service d\'IA pour le moment. Voici ce que dit le guide :',
        'matching'           => 'Articles du guide correspondants',
        'procedures'         => 'Les procédures de votre société',
        'new'                => 'Nouvelle question',
        'clear'              => 'Effacer l\'historique',
        'clear-confirm'      => 'Supprimer toutes vos conversations Deka AI dans cette société ?',
        'history-cleared'    => 'Votre historique Deka AI dans cette société est effacé.',
        'history'            => 'Questions précédentes',
        'open-help'          => 'Ouvrir l\'aide',
        'disclaimer'         => 'Les réponses viennent du guide DEKA et peuvent être fausses. Vérifiez l\'article indiqué avant d\'agir.',
        'learning-notice'    => 'Si vous marquez une réponse comme utile, l\'équipe DEKA peut lire cette question et cette réponse pour rédiger une meilleure réponse pour tous. N\'indiquez ni noms de personnes ou de clients, ni montants.',
    ],

    'guide-only' => [
        'answered'   => 'Les réponses par IA ne sont pas disponibles pour le moment. Voici ce que dit le guide :',
        'found'      => 'Les réponses par IA ne sont pas encore disponibles. Voici les articles du guide qui correspondent le mieux à votre question.',
        'none'       => 'Les réponses par IA ne sont pas encore disponibles, et aucun article du guide ne correspond à ces mots. Essayez d\'autres mots, ou ouvrez l\'aide.',
        'procedures' => 'Les réponses de l\'IA ne sont pas disponibles pour le moment. Ces procédures de votre société correspondent à votre question.',
    ],

    'suggestions' => [
        '0' => 'Comment enregistrer un paiement partiel sur une facture ?',
        '1' => 'Comment ajouter un utilisateur à ma société ?',
        '2' => 'Quoi de neuf dans DEKA ?',
    ],

    'sources' => [
        'whats-new'       => 'Nouveautés',
        'invoices'        => 'Factures clients',
        'late-deliveries' => 'Livraisons en retard',
        'late-receipts'   => 'Réceptions en retard',
        'to-receive'      => 'Commandes d\'achat à recevoir',
    ],

    'tables' => [
        'overdue'   => 'Factures en retard les plus anciennes',
        'number'    => 'Numéro',
        'customer'  => 'Client',
        'due'       => 'Échéance',
        'days-late' => 'Jours de retard',
        'owed'      => 'Reste dû',
        'reference' => 'Référence',
        'contact'   => 'Contact',
        'scheduled' => 'Prévu',
        'supplier'  => 'Fournisseur',
        'ordered'   => 'Commandé',
    ],

    'charts' => [
        'sales'           => 'Ventes',
        'purchases'       => 'Achats',
        'money-in'        => 'Encaissements',
        'money-out'       => 'Décaissements',
        'deliveries-done' => 'Livraisons effectuées',
        'receipts-done'   => 'Réceptions effectuées',
        'total'           => 'Total : :amount',
    ],

    'rankings' => [
        'customers'   => 'Meilleurs clients',
        'products'    => 'Meilleurs produits',
        'suppliers'   => 'Principaux fournisseurs',
        'product'     => 'Produit',
        'sales'       => 'Ventes',
        'quantity'    => 'Quantité',
        'orders'      => 'Commandes',
        'sales-value' => 'Valeur des ventes',
        'spent'       => 'Dépensé',
        'no-name'     => 'Sans nom',
    ],

    'blocks' => [
        'open'      => 'Ouvrir',
        'open-list' => 'Ouvrir la liste',
        'more'      => '{1} :count de plus non affiché|[2,*] :count de plus non affichés',
    ],

    'figures' => [
        'overdue' => 'Factures en retard',
        'owed'    => 'Reste dû',
        'drafts'  => 'Factures brouillon',
        'open'    => 'Ouvrir',
    ],

    'refusals' => [
        'not-allowed'  => 'Deka AI n\'est pas disponible pour vous dans cette société.',
        'paused'       => 'Deka AI est en pause pour le moment. L\'aide fonctionne toujours.',
        'empty'        => 'Saisissez d\'abord une question.',
        'too-long'     => 'Cette question est trop longue. Restez sous 1 000 caractères.',
        'rate-limited' => 'Vous avez posé beaucoup de questions cette dernière heure. Réessayez un peu plus tard.',
        'budget'       => 'Cette société a utilisé son forfait Deka AI du mois. Il repart le mois prochain. L\'aide fonctionne toujours.',
        'not-found'    => 'Cette conversation n\'est plus disponible. Posez une nouvelle question.',
        'read-only'    => 'Cette société est en lecture seule pour le moment, Deka AI ne peut donc pas enregistrer votre question.',
    ],

    'conversations' => [
        'title' => 'Vos questions Deka AI',
        'kept'  => 'Les conversations sont conservées :days jours après le dernier message.',
        'empty' => 'Vous n\'avez encore rien demandé. Utilisez le bouton Deka AI dans la barre du haut.',
    ],

    'settings' => [
        'title'            => 'Deka AI',
        'saved'            => 'Enregistré.',
        'on'               => 'Activé',
        'off'              => 'Désactivé',
        'provider'         => 'Service d\'IA',
        'provider-ready'   => 'Prêt',
        'provider-missing' => 'Aucun service d\'IA n\'est encore configuré : Deka AI répond seulement avec les articles du guide correspondants. Contactez le support DEKA pour en ajouter un.',
        'usage'            => 'Utilisation ce mois-ci',
        'usage-value'      => ':used sur :budget jetons',
        'status-help'      => 'Une fois activé, chaque personne de cette société dont le rôle le permet voit le bouton Deka AI dans la barre du haut. Les questions et le texte du guide sont envoyés au service d\'IA pour rédiger la réponse.',
        'data-help'        => 'Deka AI peut aussi répondre sur les chiffres de cette société, comme les factures en retard, les livraisons en retard et les commandes d\'achat en attente de marchandises. Ces chiffres sont alors envoyés au service d\'IA. Chacun ne voit que les chiffres que son rôle permet.',
        'data-off'         => 'Non autorisé. Deka AI répond uniquement à partir du guide.',
        'data-on'          => 'Autorisé par :name le :date.',
        'procedures-help'  => 'Avec votre accord, Deka AI peut répondre à partir des procédures publiées de votre société. Sans cet accord, chacun voit quand même les liens vers les procédures qui correspondent à sa question.',
        'procedures-off'   => 'Non autorisé. Deka AI affiche les liens vers les procédures qui correspondent et ne les lit pas.',

        'sections' => [
            'status'     => 'Statut',
            'data'       => 'Questions sur vos propres chiffres',
            'procedures' => 'Vos procédures',
        ],

        'actions' => [
            'enable'                 => 'Activer',
            'enable-description'     => 'Les questions posées à Deka AI, et les articles du guide utilisés pour y répondre, seront envoyés au service d\'IA.',
            'disable'                => 'Désactiver',
            'allow-data'             => 'Autoriser les questions sur nos chiffres',
            'allow-data-description' => 'Les chiffres de cette société (nombres et totaux, jamais de noms ni de notes) seront envoyés au service d\'IA quand quelqu\'un les demande. Votre accord est enregistré avec votre nom et la date. Vous pouvez l\'arrêter à tout moment.',
            'stop-data'              => 'Arrêter les questions sur nos chiffres',
            'allow-procedures'       => 'Autoriser Deka AI à lire nos procédures',
            'agree-procedures'       => 'Deka AI peut lire vos procédures publiées pour répondre aux questions. Leur texte est envoyé au fournisseur d\'IA.',
            'stop-procedures'        => 'Empêcher Deka AI de lire nos procédures',
        ],
    ],

    'usage' => [
        'title'     => 'Utilisation d\'Deka AI',
        'running'   => 'Deka AI fonctionne.',
        'paused'    => 'Deka AI est en pause pour toutes les sociétés.',
        'providers' => 'Services d\'IA avec une clé, dans l\'ordre où ils sont essayés : :providers',
        'empty'     => 'Aucune société n\'a encore activé Deka AI.',

        'columns' => [
            'company'   => 'Société',
            'enabled'   => 'Activé',
            'figures'   => 'Chiffres autorisés',
            'questions' => 'Questions ce mois-ci',
            'tokens'    => 'Jetons ce mois-ci',
            'budget'    => 'Budget mensuel',
        ],

        'actions' => [
            'budget'            => 'Budget',
            'budget-field'      => 'Budget mensuel en jetons',
            'budget-help'       => 'Laissez vide pour la valeur par défaut de :default jetons.',
            'pause'             => 'Mettre en pause pour tous',
            'pause-description' => 'Aucune société ne peut poser de question tant qu\'Deka AI n\'est pas relancé. À utiliser lors d\'un incident du service d\'IA.',
            'resume'            => 'Relancer',
        ],
    ],
    'saved' => [
        'title'             => 'Réponses enregistrées',
        'intro'             => 'Réponses écrites que Deka AI donne quand aucun service d\'IA ne peut répondre : aucune clé, budget mensuel de l\'entreprise épuisé, ou service indisponible. Chaque réponse est associée aux questions par ses mots. Texte simple uniquement : **gras**, et les lignes commençant par - ou 1. deviennent des listes. Les liens ne sont pas affichés.',
        'saved'             => 'Réponse enregistrée.',
        'empty'             => 'Aucune réponse enregistrée',
        'empty-description' => 'Sans elles, Deka AI répond uniquement à partir du guide.',
        'fields'            => [
            'question'      => 'Question',
            'origin'        => 'Source',
            'phrases'       => 'Autres façons de demander',
            'phrases-help'  => 'Une par ligne. Chacune est comparée séparément.',
            'answer'        => 'Réponse',
            'answer-help'   => 'Texte simple. Utilisez **gras**, et commencez les lignes par - ou 1. pour les listes. Les liens sont retirés à l\'affichage.',
            'locale'        => 'Langue',
            'audience'      => 'Qui peut la recevoir',
            'audience-help' => 'Les mêmes publics que le guide. Une réponse pour administrateurs n\'est jamais montrée aux autres utilisateurs.',
            'active'        => 'Utilisée',
            'used'          => 'Nombre d\'utilisations',
        ],
        'actions' => [
            'create'              => 'Nouvelle réponse',
            'edit'                => 'Modifier',
            'delete'              => 'Supprimer',
            'turn-on'             => 'Activer',
            'turn-on-many'        => 'Activer les réponses sélectionnées ? Lisez-les d\'abord : elles seront données à tout leur public.',
            'prepare'             => 'Préparer des réponses avec l\'IA',
            'prepare-description' => 'Interroge l\'IA sur chaque article du guide dans cette langue et garde chaque réponse désactivée jusqu\'à ce que vous l\'ayez lue. Utilise le crédit d\'IA une seule fois ; les réponses restent disponibles une fois le crédit épuisé. Aucune donnée d\'entreprise n\'est envoyée.',
            'prepare-queued'      => ':count articles en file d\'attente. Leurs réponses apparaissent ici dès qu\'elles sont prêtes.',
        ],
        'origins' => [
            'written'  => 'Rédigée',
            'prepared' => 'Préparée avec l\'IA',
            'learned'  => 'Issue d\'une réponse utile',
        ],
        'review' => [
            'learned'  => 'Ceci vient de la question d\'une personne. Avant de l\'activer, retirez tout ce qui la concerne, elle ou son entreprise : noms, clients, montants.',
            'prepared' => 'Rédigée par l\'IA à partir du guide. Vérifiez que les étapes correspondent aux écrans avant de l\'activer.',
        ],
    ],
];
