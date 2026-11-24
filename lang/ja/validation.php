<?php

return [
    'required' => ':attributeを入力してください',

    'email' => ':attributeはメール形式で入力してください',

    'string' => ':attributeは文字列で入力してください',

    'min' => [
        'string' => ':attributeは:min文字以上で入力してください',
    ],

    'max' => [
        'string' => ':attributeは:max文字以内で入力してください',
    ],

    'unique' => 'この:attributeは既に登録されています',

    'confirmed' => ':attributeと一致しません',

    'array' => ':attributeは配列形式で入力してください',

    'date_format' => ':attributeの形式が正しくありません',

    'attributes' => [
        'name' => 'お名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'new_clock_in' => '出勤時刻',
        'new_clock_out' => '退勤時刻',
        'new_break_in' => '休憩開始時刻',
        'new_break_out' => '休憩終了時刻',
        'new_break_in.*' => '休憩開始時刻',
        'new_break_out.*' => '休憩終了時刻',
        'comment' => '備考',
    ],
];
