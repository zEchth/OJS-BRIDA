<?php

namespace App\Services;

use RuntimeException;

/** DOI otomatis tidak dapat dibuat; pesannya aman ditampilkan ke editor. */
class DoiGenerationException extends RuntimeException {}
