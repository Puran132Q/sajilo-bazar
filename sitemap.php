<?php
header("Content-Type: application/xml; charset=utf-8");

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

<?php
// Static URLs
$pages = [
    ["loc" => "https://example.com/", "priority" => "1.0"],
    ["loc" => "https://example.com/about.php", "priority" => "0.8"],
    ["loc" => "https://example.com/contact.php", "priority" => "0.8"]
];

foreach ($pages as $page) {
    echo "<url>";
    echo "<loc>" . $page['loc'] . "</loc>";
    echo "<lastmod>" . date("Y-m-d") . "</lastmod>";
    echo "<priority>" . $page['priority'] . "</priority>";
    echo "</url>";
}
?>

</urlset>