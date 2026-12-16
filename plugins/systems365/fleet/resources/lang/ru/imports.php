<?php

return [
    'errors' => [
        'document-subject'       => 'Строка :row: укажите либо госномер, либо номер удостоверения водителя, но не оба.',
        'unknown-vehicle'        => 'Строка :row: в этой компании нет транспорта с номером :registration.',
        'unknown-driver'         => 'Строка :row: в этой компании нет водителя с удостоверением :licence.',
        'ambiguous-driver'       => 'Строка :row: удостоверение :licence есть у нескольких водителей. Сначала исправьте водителей.',
        'duplicate-document'     => 'Строка :row: этот документ уже записан.',
        'document-refused'       => 'Строка :row: :reason',
        'duplicate-licence'      => 'Строка :row: водитель с удостоверением :licence уже есть в этой компании.',
        'duplicate-registration' => 'Строка :row: транспорт с номером :registration уже есть в этой компании.',
        'unknown-vehicle-type'   => 'Строка :row: тип транспорта «:type» не найден.',
    ],
];
