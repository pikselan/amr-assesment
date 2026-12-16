<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Lib\Audit;
use App\Lib\Auth;
use App\Lib\Config;
use App\Lib\Csrf;
use App\Lib\Validator;

final class AuthController
{
    /**
     * @return array<string,string>
     */
    private const MESSAGES = [
        'email' => ['required' => 'Email wajib diisi.', 'email' => 'Format email tidak valid.'],
        'password' => ['required' => 'Kata sandi wajib diisi.'],
    ];

    public function show(Request $request): Response
    {
        if (Auth::is_logged_in()) {
            return Response::redirect('/home');
        }
        $rawRedirect = $request->input('redirect', '');
        $redirect = is_string($rawRedirect) ? $rawRedirect : '';
        if ($redirect === '' || $redirect[0] !== '/' || str_starts_with($redirect, '//') || str_contains($redirect, '\\')) {
            $redirect = '';
        }
        return Response::view('login', [
            'title' => 'Masuk — ' . Config::get('app.name', 'AMR Lisna'),
            'redirect' => $redirect,
        ]);
    }

    public function submit(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));

        $rawEmail = $request->input('email', '');
        $rawPassword = $request->input('password', '');
        $validated = Validator::make([
            'email' => is_scalar($rawEmail) ? (string) $rawEmail : '',
            'password' => is_scalar($rawPassword) ? (string) $rawPassword : '',
        ], [
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required'],
        ], self::MESSAGES)->validate();

        $result = Auth::attempt($validated['email'], $validated['password'], $request->ip());
        if ($result['locked']) {
            flash('warning', $result['message']);
            return Response::redirect('/login');
        }
        if (!$result['ok'] || $result['user'] === null) {
            flash('error', $result['message']);
            return Response::redirect('/login');
        }

        $choices = Auth::choices();
        if (count($choices) === 1) {
            Auth::login($result['user'], (int) $choices[0]['instansi']['id'], isset($choices[0]['subsistems'][0]) ? (int) $choices[0]['subsistems'][0]['id'] : null);
            flash('success', 'Login berhasil.');
            return Response::redirect('/home');
        }

        Auth::login($result['user']);
        flash('success', 'Login berhasil. Pilih instansi/subsistem untuk melanjutkan.');
        return Response::redirect('/instansi');
    }

    public function logout(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        $userId = Auth::user_id();
        Auth::logout();
        Audit::log('logout', ['entity_type' => 'user', 'entity_id' => $userId, 'user_id' => $userId]);
        flash('info', 'Anda telah keluar dari sistem.');
        return Response::redirect('/login');
    }

    /**
     * @return array<int,array{instansi:array<string,mixed>,subsistems:array<int,array<string,mixed>>}>
     */
    public function choices(Request $request): Response
    {
        Auth::requireLogin();
        $choices = Auth::choices();
        if ($choices === []) {
            flash('warning', 'Tidak ada instansi aktif yang dapat Anda akses.');
            Auth::logout();
            return Response::redirect('/login');
        }
        return Response::view('select-instansi', [
            'title' => 'Pilih Instansi — ' . Config::get('app.name', 'AMR Lisna'),
            'choices' => $choices,
            'selectedInstansi' => Auth::instansiId(),
            'selectedSubsistem' => Auth::subsistemId(),
        ]);
    }

    public function select(Request $request): Response
    {
        Auth::requireLogin();
        Csrf::verify($request->input('csrf_token'));

        $rawInstansi = $request->input('instansi_id', '');
        $rawSubsistem = $request->input('subsistem_id');
        $validated = Validator::make([
            'instansi_id' => is_scalar($rawInstansi) ? (string) $rawInstansi : '',
            'subsistem_id' => is_scalar($rawSubsistem) && $rawSubsistem !== '' ? (string) $rawSubsistem : null,
        ], [
            'instansi_id' => ['required', 'integer'],
            'subsistem_id' => ['nullable', 'integer'],
        ])->validate();

        Auth::setInstansi((int) $validated['instansi_id'], $validated['subsistem_id'] === null ? null : (int) $validated['subsistem_id']);
        Audit::log('instansi.select', ['entity_type' => 'instansi', 'entity_id' => (int) $validated['instansi_id']]);
        flash('success', 'Pilihan instansi disimpan.');
        return Response::redirect('/home');
    }
}
