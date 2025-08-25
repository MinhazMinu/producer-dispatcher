#!/bin/bash

# Test script for Kafka Producer-Consumer setup
echo "=== Kafka Producer-Consumer Test ==="
echo ""

# Check if containers are running
echo "1. Checking if containers are running..."
docker compose ps

echo ""
echo "2. Starting containers if needed..."
docker compose up -d

echo ""
echo "3. Waiting for Kafka to be ready..."
sleep 10

echo ""
echo "4. Creating Kafka topics if they don't exist..."
docker compose exec kafka kafka-topics --create --topic inbound_high --bootstrap-server localhost:9092 --partitions 1 --replication-factor 1 --if-not-exists
docker compose exec kafka kafka-topics --create --topic inbound_low --bootstrap-server localhost:9092 --partitions 1 --replication-factor 1 --if-not-exists

echo ""
echo "5. Listing available topics..."
docker compose exec kafka kafka-topics --list --bootstrap-server localhost:9092

echo ""
echo "6. Starting dispatcher consumers in background..."
docker compose exec -d dispatcher_php php artisan kafka:consume-all

echo ""
echo "7. Waiting for consumers to start..."
sleep 5

echo ""
echo "8. Testing message production (you can trigger this from producer app)..."
echo "   - Use producer app to send messages to inbound_high and inbound_low topics"
echo "   - Check dispatcher logs: docker compose logs dispatcher_php"

echo ""
echo "9. To manually test with Kafka console producer:"
echo "   High priority: docker compose exec kafka kafka-console-producer --topic inbound_high --bootstrap-server localhost:9092"
echo "   Low priority: docker compose exec kafka kafka-console-producer --topic inbound_low --bootstrap-server localhost:9092"

echo ""
echo "10. To view consumer logs:"
echo "    docker compose logs -f dispatcher_php"

echo ""
echo "11. To stop consumers:"
echo "    docker compose exec dispatcher_php pkill -f 'artisan kafka:consume'"

echo ""
echo "=== Test Setup Complete ==="
