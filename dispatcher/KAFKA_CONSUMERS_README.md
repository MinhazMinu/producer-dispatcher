# Kafka Message Consumers for Dispatcher Application

This application contains Kafka consumers that listen to messages from the `inbound_high` and `inbound_low` topics produced by the producer application.

## Overview

The dispatcher application includes:
- **KafkaConsumerService**: Core service for consuming Kafka messages
- **Console Commands**: Artisan commands to run consumers
- **Logging**: All consumed messages are logged with detailed information

## Available Commands

### 1. High Priority Consumer
Consumes messages from the `inbound_high` topic:
```bash
# Run via Docker
docker compose exec dispatcher_php php artisan kafka:consume-high

# With options
docker compose exec dispatcher_php php artisan kafka:consume-high --timeout=60 --group=my-custom-group
```

### 2. Low Priority Consumer
Consumes messages from the `inbound_low` topic:
```bash
# Run via Docker
docker compose exec dispatcher_php php artisan kafka:consume-low

# With options
docker compose exec dispatcher_php php artisan kafka:consume-low --timeout=60 --group=my-custom-group
```

### 3. All Consumers (Recommended)
Runs both high and low priority consumers simultaneously in separate processes:
```bash
# Run both consumers together
docker compose exec dispatcher_php php artisan kafka:consume-all

# With timeout
docker compose exec dispatcher_php php artisan kafka:consume-all --timeout=300
```

## Command Options

- `--timeout=SECONDS`: Set a timeout for the consumer (0 for infinite, default)
- `--group=GROUP_ID`: Override the default consumer group ID

## Configuration

### Environment Variables
The following environment variables control Kafka behavior:

```bash
# Kafka Broker Configuration
KAFKA_BROKERS=localhost:9092
KAFKA_SECURITY_PROTOCOL=PLAINTEXT

# Consumer Configuration
KAFKA_CONSUMER_GROUP_ID=dispatcher-group
KAFKA_OFFSET_RESET=latest
KAFKA_AUTO_COMMIT=true
KAFKA_ERROR_SLEEP=5

# Topic-specific Consumer Groups
KAFKA_HIGH_PRIORITY_GROUP_ID=dispatcher-high-priority
KAFKA_LOW_PRIORITY_GROUP_ID=dispatcher-low-priority
```

### Kafka Configuration File
The main configuration is in `config/kafka.php` which includes:
- Connection settings
- Consumer group configurations
- Topic-specific settings
- Error handling parameters

## Message Processing

Currently, all consumed messages are:
1. **Logged** with detailed information including:
   - Topic name
   - Message priority (HIGH/LOW)
   - Partition and offset information
   - Headers and payload
   - Timestamp
   - Consumer group

2. **Structured logging** for easy debugging and monitoring

## Log Locations

Messages are logged to:
- Laravel log files: `storage/logs/laravel.log`
- Console output (when running commands)

## Usage Examples

### Basic Usage
```bash
# Start consuming all messages
docker compose exec dispatcher_php php artisan kafka:consume-all
```

### Development/Testing
```bash
# Run with timeout for testing
docker compose exec dispatcher_php php artisan kafka:consume-high --timeout=30

# Run with custom consumer group
docker compose exec dispatcher_php php artisan kafka:consume-low --group=test-group
```

### Production Deployment
```bash
# Run as background process
docker compose exec -d dispatcher_php php artisan kafka:consume-all

# Or use a process manager like Supervisor
```

## Signal Handling

The consumers handle graceful shutdown via:
- `SIGTERM`: Graceful shutdown
- `SIGINT`: Graceful shutdown (Ctrl+C)
- `SIGALRM`: Timeout handling

## Architecture

```
Producer App → Kafka Topics → Dispatcher App
                     ↓
              inbound_high  →  High Priority Consumer
              inbound_low   →  Low Priority Consumer
                     ↓
                Application Logs
```

## Consumer Groups

- **dispatcher-high-priority**: Consumes from `inbound_high` topic
- **dispatcher-low-priority**: Consumes from `inbound_low` topic

This separation allows for:
- Independent scaling of high vs low priority processing
- Different processing strategies per priority level
- Isolated consumer group management

## Extending Functionality

To add custom message processing:

1. **Modify KafkaConsumerService::processMessage()** to add business logic
2. **Add new console commands** for specific processing requirements
3. **Create dedicated handlers** for different message types
4. **Implement database storage** for message persistence
5. **Add queue jobs** for asynchronous processing

## Troubleshooting

### Common Issues

1. **Consumer not receiving messages**:
   - Check Kafka broker connectivity
   - Verify topic names match producer
   - Check consumer group configuration

2. **Permission errors**:
   - Ensure proper Docker volume mounts
   - Check file permissions in storage/logs

3. **Memory issues with long-running consumers**:
   - Implement proper timeout handling
   - Monitor memory usage
   - Consider restarting consumers periodically

### Debugging

Enable debug mode in `.env`:
```bash
KAFKA_DEBUG=true
LOG_LEVEL=debug
```

This will provide detailed Kafka client debugging information.

## Next Steps

This implementation provides a foundation for message consumption. Consider adding:
- Database storage for consumed messages
- Message deduplication
- Error queues for failed processing
- Metrics and monitoring
- Message transformation and routing
- Integration with other Laravel features (Jobs, Events, etc.)
