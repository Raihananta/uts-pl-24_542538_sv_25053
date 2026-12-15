<?php
// Dijalankan dari folder backend:  php ../tools/patch.php
// Menambah HasApiTokens + relasi notes di User, dan JSON error untuk api/*.

$f = 'app/Models/User.php';
$c = file_get_contents($f);

if (strpos($c, 'HasApiTokens') === false) {
    $c = str_replace(
        'use Illuminate\Notifications\Notifiable;',
        "use Illuminate\\Notifications\\Notifiable;\nuse Laravel\\Sanctum\\HasApiTokens;",
        $c
    );
    $c = str_replace('use HasFactory, Notifiable;', 'use HasApiTokens, HasFactory, Notifiable;', $c);
}
if (strpos($c, 'function notes') === false) {
    $pos = strrpos($c, '}');
    $c = substr($c, 0, $pos)
        . "\n    public function notes()\n    {\n        return \$this->hasMany(Note::class);\n    }\n}\n";
}
file_put_contents($f, $c);
echo "OK  User.php\n";

$f = 'bootstrap/app.php';
$a = file_get_contents($f);
if (strpos($a, 'shouldRenderJsonWhen') === false) {
    $new = preg_replace_callback(
        '/->withExceptions\(function \(Exceptions \$exceptions\)(: void)? \{.*?\}\)/s',
        function () {
            return "->withExceptions(function (Exceptions \$exceptions): void {\n"
                . "        \$exceptions->shouldRenderJsonWhen(\n"
                . "            fn (\\Illuminate\\Http\\Request \$request, \\Throwable \$e) => \$request->is('api/*') || \$request->expectsJson()\n"
                . "        );\n    })";
        },
        $a,
        1,
        $count
    );
    if ($count === 1) {
        file_put_contents($f, $new);
        echo "OK  bootstrap/app.php\n";
    } else {
        echo "GAGAL otomatis: edit bootstrap/app.php manual (lihat README)\n";
    }
} else {
    echo "SKIP bootstrap/app.php (sudah ada)\n";
}
