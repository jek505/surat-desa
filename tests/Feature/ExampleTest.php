<?php

it('halaman utama dapat dibuka', function () {
    $this->get('/')->assertOk();
});
