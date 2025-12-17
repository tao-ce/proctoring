<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

// GENERATED CODE -- DO NOT EDIT!

namespace Storer;

/**
 */
class StorerServiceClient extends \Grpc\BaseStub {

    /**
     * @param string $hostname hostname
     * @param array $opts channel options
     * @param \Grpc\Channel $channel (optional) re-use channel object
     */
    public function __construct($hostname, $opts, $channel = null) {
        parent::__construct($hostname, $opts, $channel);
    }

    /**
     * @param \Storer\StorePayloadRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function StorePayload(\Storer\StorePayloadRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/storer.StorerService/StorePayload',
        $argument,
        ['\Google\Protobuf\BoolValue', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Storer\GetPayloadRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function GetPayload(\Storer\GetPayloadRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/storer.StorerService/GetPayload',
        $argument,
        ['\Storer\GetPayloadResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Storer\StorePayloadsRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function StorePayloads(\Storer\StorePayloadsRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/storer.StorerService/StorePayloads',
        $argument,
        ['\Google\Protobuf\BoolValue', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Storer\GetPayloadsRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function GetPayloads(\Storer\GetPayloadsRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/storer.StorerService/GetPayloads',
        $argument,
        ['\Storer\GetPayloadsResponse', 'decode'],
        $metadata, $options);
    }

}
