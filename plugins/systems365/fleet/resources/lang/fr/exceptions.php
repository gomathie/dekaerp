<?php

return [
    'not-enabled'           => 'La flotte n\'est pas activée pour la société #:company. Un administrateur peut l\'activer sous Flotte > Configuration > Paramètres.',
    'logistics-needs-fleet' => 'La flotte ne peut pas être désactivée tant que la logistique est activée pour cette société : les tournées utilisent ses véhicules et chauffeurs. Désactivez d\'abord la logistique.',

    'downtime-reason-required'   => 'Indiquez pourquoi le véhicule est immobilisé.',
    'downtime-starts-in-future'  => 'Une immobilisation ne peut pas commencer dans le futur.',
    'downtime-already-open'      => 'Ce véhicule est déjà immobilisé. Remettez-le d’abord en service.',
    'downtime-overlaps'          => 'Ce début tombe dans une immobilisation précédente de ce véhicule.',
    'downtime-ends-in-future'    => 'Un véhicule ne peut pas être remis en service dans le futur.',
    'downtime-not-open'          => 'Ce véhicule n’est pas immobilisé.',
    'downtime-ends-before-start' => 'Le véhicule a été immobilisé le :start : il ne peut pas être remis en service avant.',
    'downtime-other-company'     => 'Ce véhicule appartient à une société dont vous n’êtes pas membre.',
];
