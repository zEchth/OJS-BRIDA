<?php

it('menampilkan beranda publik', function () {
    $this->get('/')->assertOk();
});
