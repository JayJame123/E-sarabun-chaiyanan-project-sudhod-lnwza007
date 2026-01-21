#!/bin/bash

CHAIN_NAME="esaraban"
STREAM_NAME="esaraban_docs"
RPC_PORT="4334"
RPC_USER="multichainrpc"
RPC_PASS="esaraban_rpc_2024"

DATA_DIR="/root/.multichain"

# Check if chain already exists
if [ ! -d "$DATA_DIR/$CHAIN_NAME" ]; then
    echo "Creating new blockchain: $CHAIN_NAME"
    multichain-util create $CHAIN_NAME -default-rpc-port=$RPC_PORT
    
    # REPLACE the auto-generated password with our own
    sed -i "s/^rpcpassword=.*/rpcpassword=$RPC_PASS/" $DATA_DIR/$CHAIN_NAME/multichain.conf
    
    # Add network access settings
    echo "rpcallowip=0.0.0.0/0" >> $DATA_DIR/$CHAIN_NAME/multichain.conf
    echo "rpcbind=0.0.0.0" >> $DATA_DIR/$CHAIN_NAME/multichain.conf
else
    echo "Chain already exists, updating password..."
    sed -i "s/^rpcpassword=.*/rpcpassword=$RPC_PASS/" $DATA_DIR/$CHAIN_NAME/multichain.conf
fi

echo "MultiChain Config:"
cat $DATA_DIR/$CHAIN_NAME/multichain.conf

echo ""
echo "Starting MultiChain daemon..."
multichaind $CHAIN_NAME -daemon -rpcallowip=0.0.0.0/0 -rpcbind=0.0.0.0

# Wait for daemon to start
sleep 5

# Create stream if it doesn't exist
echo "Creating stream: $STREAM_NAME"
multichain-cli $CHAIN_NAME create stream $STREAM_NAME true 2>/dev/null || echo "Stream already exists"
multichain-cli $CHAIN_NAME subscribe $STREAM_NAME 2>/dev/null || echo "Already subscribed"

echo ""
echo "========================================="
echo "MultiChain is ready!"
echo "RPC: http://0.0.0.0:$RPC_PORT"
echo "User: $RPC_USER"
echo "Pass: $RPC_PASS"
echo "========================================="

# Keep container running
tail -f /dev/null
