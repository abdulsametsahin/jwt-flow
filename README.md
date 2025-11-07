# PHP JWT Authentication System

Plain PHP implementation of JWT authentication with RS256 and Redis-based token blacklist.

## Architecture

```
┌─────────────────┐      ┌─────────────────┐      ┌─────────────────┐
│   Auth Server   │      │  Microservice   │      │      Redis      │
│   Port 8001     │      │   Port 8002     │      │   Port 6379     │
│                 │      │                 │      │                 │
│  private.pem ✓  │      │  public.pem ✓   │      │   Blacklist     │
│  (signs tokens) │      │ (verifies only) │      │   Storage       │
└─────────────────┘      └─────────────────┘      └─────────────────┘
```

## Flow Diagrams

### Login Flow
```
Client          Auth Server         Redis
  │                 │                  │
  ├─POST /login────>│                  │
  │                 │                  │
  │                 ├─validate         │
  │                 ├─generate JWT     │
  │                 │  (RS256)         │
  │<────JWT token───┤                  │
  │                 │                  │
```

### Access Protected Resource
```
Client          Microservice       Redis
  │                 │                  │
  ├─GET /protected─>│                  │
  │ Bearer: token   │                  │
  │                 ├─verify signature │
  │                 │  (public key)    │
  │                 ├─check JTI───────>│
  │                 │<─not blacklisted─┤
  │<────response────┤                  │
  │                 │                  │
```

### Logout Flow
```
Client          Auth Server         Redis
  │                 │                  │
  ├─POST /logout───>│                  │
  │ Bearer: token   │                  │
  │                 ├─extract JTI      │
  │                 ├─blacklist───────>│
  │                 │  (with TTL)      │
  │<────success─────┤                  │
  │                 │                  │
```

## Project Structure

```
jwt-flow/
├── auth-server/index.php       # Login, Logout endpoints
├── microservice/index.php      # Protected resources
├── shared/
│   ├── JWTHelper.php           # JWT utilities
│   ├── RedisBlacklist.php      # Blacklist manager
│   └── keys/
│       ├── private.pem         # RS256 private key
│       └── public.pem          # RS256 public key
└── composer.json
```

## Quick Start

### 1. Install
```bash
composer install
```

### 2. Start Redis
```bash
redis-server
```

### 3. Run Servers
```bash
# Terminal 1
php -S localhost:8001 -t auth-server

# Terminal 2
php -S localhost:8002 -t microservice
```

### 4. Test
```bash
# Login
TOKEN=$(curl -s -X POST http://localhost:8001/login \
  -H "Content-Type: application/json" \
  -d '{"username":"john","password":"password123"}' \
  | jq -r '.token')

# Access protected resource
curl http://localhost:8002/protected \
  -H "Authorization: Bearer $TOKEN"

# Logout
curl -X POST http://localhost:8001/logout \
  -H "Authorization: Bearer $TOKEN"

# Try access again (should fail)
curl http://localhost:8002/protected \
  -H "Authorization: Bearer $TOKEN"
```

## API Endpoints

### Auth Server (8001)
- `POST /login` - Generate JWT token
- `POST /logout` - Blacklist token
- `GET /health` - Health check

### Microservice (8002)
- `GET /protected` - Protected resource
- `GET /user` - User info from token
- `GET /health` - Health check

## Token Structure

```json
{
  "sub": "john",
  "name": "John",
  "role": "user",
  "iat": 1699364234,
  "exp": 1699367834,
  "jti": "unique-id"
}
```

## Security Features

- **RS256**: Asymmetric signing (auth signs, microservice verifies)
- **Token Expiration**: 1 hour TTL
- **JTI**: Unique token ID for blacklisting
- **Redis TTL**: Auto-cleanup of expired tokens
- **Service Separation**: Private key isolated to auth server

## Notes

`password123` for any username. 
