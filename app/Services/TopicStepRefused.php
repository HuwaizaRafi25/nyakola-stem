<?php

namespace App\Services;

use RuntimeException;

/** Langkah studio dikirim di luar urutan (mis. misi sebelum membandingkan Uji A dan B). Pesannya untuk siswa. */
class TopicStepRefused extends RuntimeException {}
