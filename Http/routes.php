<?php

Route::group(['middleware' => ['web', 'auth']], function () {

    // User: manage own signatures
    Route::get('/hexaweb/signature/my',           'Modules\HexawebSignature\Http\Controllers\SignatureController@mySignatures')
        ->name('hexaweb.signature.my');
    Route::post('/hexaweb/signature/save',        'Modules\HexawebSignature\Http\Controllers\SignatureController@save')
        ->name('hexaweb.signature.save');
    Route::post('/hexaweb/signature/delete',      'Modules\HexawebSignature\Http\Controllers\SignatureController@delete')
        ->name('hexaweb.signature.delete');
    Route::post('/hexaweb/signature/set-default', 'Modules\HexawebSignature\Http\Controllers\SignatureController@setDefault')
        ->name('hexaweb.signature.set_default');

    // AJAX: get a user's signatures (for reply form dropdown)
    Route::get('/hexaweb/signature/list',         'Modules\HexawebSignature\Http\Controllers\SignatureController@listForUser')
        ->name('hexaweb.signature.list');

    // Admin: mailbox defaults
    Route::get('/hexaweb/signature/mailbox-defaults',       'Modules\HexawebSignature\Http\Controllers\SignatureController@mailboxDefaults')
        ->name('hexaweb.signature.mailbox_defaults');
    Route::post('/hexaweb/signature/mailbox-defaults/save', 'Modules\HexawebSignature\Http\Controllers\SignatureController@mailboxDefaultsSave')
        ->name('hexaweb.signature.mailbox_defaults_save');
});
