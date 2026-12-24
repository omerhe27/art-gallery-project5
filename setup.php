<?php
$p = new PDO('mysql:host=localhost', 'root', '');
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$p->exec('CREATE DATABASE IF NOT EXISTS art_gallery');
$p->exec('USE art_gallery');
$p->exec('CREATE TABLE IF NOT EXISTS paintings (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200), artist VARCHAR(100), year INT, subject VARCHAR(50), genre VARCHAR(50), image_path VARCHAR(200))');
if (!$p->query('SELECT COUNT(*) FROM paintings')->fetchColumn()) {
    $s = $p->prepare('INSERT INTO paintings (title,artist,year,subject,genre,image_path) VALUES (?,?,?,?,?,?)');
    $subj = ['History','Person','Landscape'];
    $gen = ['Baroque','Renaissance','Realism'];
    $i = 0;
    foreach (['brera','nga'] as $f) for ($n = 1; $n <= 4; $n++, $i++)
        $s->execute(["Sample Painting ".($i+1), 'Unknown', 1700+$i*20, $subj[$i%3], $gen[$i%3], "images/$f$n.jpg"]);
}
echo "DONE\n";