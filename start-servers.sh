#!/bin/bash

echo "Starting JWT Authentication System..."
echo ""
echo "Auth Server will run on: http://localhost:8001"
echo "Microservice will run on: http://localhost:8002"
echo ""
echo "Press Ctrl+C to stop all servers"
echo ""

php -S localhost:8001 -t auth-server > auth-server.log 2>&1 &
AUTH_PID=$!

php -S localhost:8002 -t microservice > microservice.log 2>&1 &
MICRO_PID=$!

echo "Auth Server (PID: $AUTH_PID) - log: auth-server.log"
echo "Microservice (PID: $MICRO_PID) - log: microservice.log"
echo ""
echo "Servers started! Run './test-flow.sh' to test the system."

trap "echo ''; echo 'Stopping servers...'; kill $AUTH_PID $MICRO_PID; exit" INT
wait
