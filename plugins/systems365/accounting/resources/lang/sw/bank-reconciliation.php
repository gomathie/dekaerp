<?php

return [
    'statement-name' => 'Taarifa ya :from hadi :to',
    'entry-label'    => 'Mstari wa taarifa ya benki',

    'fields' => [
        'date'            => 'tarehe',
        'amount'          => 'kiasi',
        'balance'         => 'salio',
        'opening-balance' => 'Salio la kufungua',
        'closing-balance' => 'Salio la kufunga',
    ],

    'errors' => [
        'not-allowed'            => 'Huwezi kulinganisha akaunti hii ya benki.',
        'not-a-bank-journal'     => 'Chagua jarida la benki au la fedha taslimu.',
        'foreign-currency'       => 'Jarida hili linatumia sarafu ya kigeni. Kwa sasa ni akaunti za benki zilizo kwa sarafu ya kampuni pekee zinazoweza kulinganishwa.',
        'missing-bank-account'   => 'Jarida hili halina akaunti ya benki. Kwanza weka akaunti yake chaguomsingi.',
        'empty-file'             => 'Faili halina mistari ya taarifa.',
        'too-many-rows'          => 'Faili lina zaidi ya mistari :max. Ligawe katika taarifa ndogo zaidi.',
        'bad-row'                => 'Mstari :row: :field haisomeki. Kagua nambari za safu wima na muundo wa tarehe.',
        'already-reconciled'     => 'Mstari huu tayari umelinganishwa.',
        'payment-does-not-match' => 'Malipo hayo hayalingani na mstari huu: lazima yawe kwenye jarida lilelile la benki, kwa kiasi na mwelekeo uleule, na yasiwe yamelinganishwa tayari.',
        'expense-does-not-match' => 'Gharama hiyo hailingani na mstari huu: lazima iwe imelipwa kutoka akaunti ileile ya benki, kwa kiasi kilekile, ndani ya siku chache za mstari, na isiwe imelinganishwa tayari.',
        'account-not-allowed'    => 'Akaunti hiyo haiwezi kutumika hapa. Akaunti za wateja na wasambazaji hulipwa kwa kulinganisha malipo.',
        'not-template'           => 'Faili la Excel lazima litumie kiolezo cha taarifa cha DEKA. Kipakue kutoka dirisha hili, au leta faili la benki yako kama CSV.',
        'template-value'         => 'Mstari :row: :field haisomeki. Andika kiasi kwa nukta na bila alama ya sarafu, kwa mfano 1250.50.',
        'template-date'          => 'Mstari :row: andika tarehe kama YYYY-MM-DD, kwa mfano 2026-11-30.',
        'template-required'      => 'Mstari :row: Tarehe, Maelezo na pesa zilizoingia au zilizotoka zinahitajika.',
        'template-both'          => 'Mstari :row: weka kiasi kwenye Money in au kwenye Money out, si zote mbili.',
        'template-formula'       => 'Mstari :row: :column inaanza na herufi ambayo lahajedwali huendesha kama fomula. Iondoe kisha uilete tena.',
        'template-currency'      => 'Taarifa hii iko kwa :file, lakini akaunti ya benki iko kwa :journal. Ilete kwenye akaunti ya :file.',
        'template-unbalanced'    => 'Taarifa hailingani: salio la kufungua :opening pamoja na zilizoingia :in kutoa zilizotoka :out ni :computed, lakini salio la kufunga ni :closing (tofauti :difference).',
        'nothing-new'            => 'Mistari yote ya faili hili tayari imeletwa: kumbukumbu zake tayari ziko kwenye akaunti hii ya benki.',
    ],
];
