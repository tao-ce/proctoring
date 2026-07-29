// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package store

import (
	"context"
	"errors"
	"log"

	"cloud.google.com/go/firestore"
	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/status"
)

var (
	// ErrNotFound is triggered when they key is not found on the store
	ErrNotFound = errors.New("key not found")
	// ErrMultipleValues is triggered when only one value was expected but got more from a key
	ErrMultipleValues = errors.New("key is matching to more than one value")
)

type FirestoreStorage struct {
	firestoreClient *firestore.Client
	namespace       string
}

func NewMessageStore(ctx context.Context, projectID string, databaseID string, namespace string) (*FirestoreStorage, error) {
	if databaseID == "" {
		databaseID = "(default)"
		log.Println("Firestore DatabaseID is not set, connecting to default database")
	}
	log.Printf("Firestore DatabaseID: [%s]", string(databaseID))
	

	client, err := firestore.NewClientWithDatabase(ctx, projectID, databaseID)
	if err != nil {
		return nil, err
	}

	return &FirestoreStorage{
		firestoreClient: client,
		namespace:       namespace,
	}, nil
}

func (e *FirestoreStorage) Put(ctx context.Context, key []byte, value map[string]interface{}) error {
	_, err := e.GetProctoringDocRef(key).Set(ctx, value, firestore.MergeAll)
	if err != nil {
		return err
	}
	return nil
}

func (e *FirestoreStorage) Get(ctx context.Context, key []byte) (map[string]interface{}, error) {
	documentSnapshot, err := e.GetProctoringDocRef(key).Get(ctx)
	if err != nil {
		if status.Code(err) == codes.NotFound {
			return nil, ErrNotFound
		}
		return nil, err
	}

	if documentSnapshot == nil {
		log.Printf("[%s] Error in firestore Get - documentSnapshot not found", string(key))
		return nil, ErrNotFound
	}

	return documentSnapshot.Data(), nil
}

func (e *FirestoreStorage) GetProctoringDocRef(key []byte) *firestore.DocumentRef {
	return e.firestoreClient.Collection(e.namespace).Doc("stores").Collection("proctoring").Doc(string(key))
}

func (e *FirestoreStorage) Delete(ctx context.Context, key []byte) error {

	_, err := e.GetProctoringDocRef(key).Delete(ctx)

	return err
}

func (e *FirestoreStorage) RunTransaction(
	ctx context.Context,
	f func(context.Context, *firestore.Transaction) error,
) error {
	if err := e.firestoreClient.RunTransaction(ctx, f, firestore.MaxAttempts(20)); err != nil {
		log.Println("Error in firestore issue with transaction")
		return err
	}
	return nil
}
