<?php

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

it('reports contact delivery failures while showing a safe message', function () {
    Exceptions::fake();
    Mail::shouldReceive('to')
        ->once()
        ->andThrow(new RuntimeException('SMTP transport failed'));

    $this->from(route('contact'))
        ->post(route('contact.store'), [
            'name' => 'Test Guest',
            'email' => 'guest@example.test',
            'subject' => 'Question',
            'message' => 'Test message',
        ])
        ->assertRedirect(route('contact'))
        ->assertSessionHas('error', 'Pesan belum dapat dikirim. Silakan coba lagi atau hubungi kami langsung.');

    Exceptions::assertReported(RuntimeException::class);
});
