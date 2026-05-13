#!/bin/bash

set -u

echo "=== Dispatcher Kafka Connectivity Check ==="
echo

if [ ! -f artisan ]; then
    echo "This script must be run inside the dispatcher app directory."
    echo "Expected: /var/www/html/dispatcher"
    echo "Current:  $(pwd)"
    exit 1
fi

echo "1. Runtime context"
echo "   User: $(whoami)"
echo "   PWD:  $(pwd)"
echo "   PHP:  $(php -v | head -n 1)"
echo

echo "2. Laravel Kafka-related env"
php -r '
$keys = [
    "KAFKA_BROKERS",
    "KAFKA_SECURITY_PROTOCOL",
    "KAFKA_MECHANISMS",
    "KAFKA_USERNAME",
    "KAFKA_CONSUMER_GROUP_ID",
    "KAFKA_HIGH_PRIORITY_GROUP_ID",
    "KAFKA_LOW_PRIORITY_GROUP_ID",
    "KAFKA_CONSUMER_DEFAULT_TIMEOUT"
];
foreach ($keys as $key) {
    $value = getenv($key);
    if ($key === "KAFKA_PASSWORD" && $value !== false && $value !== "") {
        $value = str_repeat("*", strlen($value));
    }
    echo "   {$key}=" . (($value === false || $value === "") ? "<empty>" : $value) . PHP_EOL;
}
'
echo

echo "3. PHP extensions"
php -r '
$required = ["rdkafka", "pcntl", "redis"];
foreach ($required as $ext) {
    echo "   {$ext}: " . (extension_loaded($ext) ? "loaded" : "missing") . PHP_EOL;
}
'
echo

echo "4. Laravel resolved config"
php artisan tinker --execute="
echo '   kafka.brokers=' . config('kafka.brokers') . PHP_EOL;
echo '   kafka.consumer_timeout_ms=' . config('kafka.consumer_timeout_ms') . PHP_EOL;
echo '   kafka.consumer_topics.inbound_high.group_id=' . config('kafka.consumer_topics.inbound_high.group_id') . PHP_EOL;
echo '   kafka.consumer_topics.inbound_low.group_id=' . config('kafka.consumer_topics.inbound_low.group_id') . PHP_EOL;
"
echo

echo "5. Broker DNS + TCP reachability"
php -r '
$brokers = getenv("KAFKA_BROKERS") ?: "kafka-1:9092";
foreach (explode(",", $brokers) as $broker) {
    $broker = trim($broker);
    if ($broker === "") {
        continue;
    }

    [$host, $port] = array_pad(explode(":", $broker, 2), 2, "9092");
    $resolved = gethostbyname($host);
    $ip = $resolved === $host ? "unresolved" : $resolved;
    echo "   {$broker} -> {$ip}";

    $errno = 0;
    $errstr = "";
    $fp = @fsockopen($host, (int) $port, $errno, $errstr, 5);
    if ($fp) {
        fclose($fp);
        echo " | TCP OK" . PHP_EOL;
    } else {
        echo " | TCP FAIL ({$errno}: {$errstr})" . PHP_EOL;
    }
}
'
echo

echo "6. Native rdkafka metadata probe"
php -r '
if (!extension_loaded("rdkafka")) {
    fwrite(STDERR, "   rdkafka extension is missing" . PHP_EOL);
    exit(2);
}

$brokers = getenv("KAFKA_BROKERS") ?: "kafka-1:9092";
$groupId = (getenv("KAFKA_LOW_PRIORITY_GROUP_ID") ?: "dispatcher-low-priority") . "-probe-" . getmypid();

try {
    $conf = new RdKafka\Conf();
    $conf->set("bootstrap.servers", $brokers);
    $conf->set("group.id", $groupId);

    $securityProtocol = getenv("KAFKA_SECURITY_PROTOCOL");
    if ($securityProtocol !== false && $securityProtocol !== "") {
        $conf->set("security.protocol", $securityProtocol);
    }

    $mechanisms = getenv("KAFKA_MECHANISMS");
    if ($mechanisms !== false && $mechanisms !== "") {
        $conf->set("sasl.mechanisms", $mechanisms);
    }

    $username = getenv("KAFKA_USERNAME");
    if ($username !== false && $username !== "") {
        $conf->set("sasl.username", $username);
    }

    $password = getenv("KAFKA_PASSWORD");
    if ($password !== false && $password !== "") {
        $conf->set("sasl.password", $password);
    }

    $consumer = new RdKafka\KafkaConsumer($conf);
    $metadata = $consumer->getMetadata(true, null, 10000);
    $topics = [];

    foreach ($metadata->getTopics() as $topic) {
        $topics[] = $topic->getTopic();
    }

    sort($topics);

    echo "   Metadata fetch: OK" . PHP_EOL;
    echo "   Topic count: " . count($topics) . PHP_EOL;
    echo "   Topics: " . (empty($topics) ? "<none>" : implode(", ", array_slice($topics, 0, 20))) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "   Metadata fetch: FAIL" . PHP_EOL);
    fwrite(STDERR, "   " . get_class($e) . ": " . $e->getMessage() . PHP_EOL);
    exit(3);
}
'
echo

echo "7. Short artisan consumer probe"
echo "   Running: php artisan kafka:consume-low --timeout=5"
php artisan kafka:consume-low --timeout=5
$status=$?
echo "   Exit code: $status"
echo

echo "=== End Kafka Connectivity Check ==="
