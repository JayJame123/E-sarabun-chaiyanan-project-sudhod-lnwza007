FROM ubuntu:22.04

# Install dependencies
RUN apt-get update && apt-get install -y \
    wget \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Download and install MultiChain
RUN cd /tmp && \
    wget https://www.multichain.com/download/multichain-2.3.3.tar.gz && \
    tar -xvzf multichain-2.3.3.tar.gz && \
    cd multichain-2.3.3 && \
    mv multichaind multichain-cli multichain-util /usr/local/bin/ && \
    cd / && rm -rf /tmp/multichain*

# Create data directory
RUN mkdir -p /root/.multichain

# Copy initialization script
COPY init-chain.sh /init-chain.sh
RUN chmod +x /init-chain.sh

# Expose RPC port
EXPOSE 4334

# Run initialization and start daemon
CMD ["/init-chain.sh"]
