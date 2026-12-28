import React, { useEffect, useState } from 'react';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import {
  SortableContext,
  arrayMove,
  rectSortingStrategy,
  sortableKeyboardCoordinates,
  useSortable,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

function SortableThumb({
  id,
  url,
  alt,
  onRemove,
  removeLabel,
  dragLabel,
  disabled,
}) {
  const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
    id,
    disabled,
  });
  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
  };

  return (
    <div
      ref={setNodeRef}
      style={style}
      className={`relative group ${isDragging ? 'z-10 opacity-70' : ''}`}
    >
      <button
        type="button"
        className="absolute -bottom-1 -left-1 z-10 btn btn-ghost btn-xs btn-circle cursor-grab touch-none active:cursor-grabbing bg-base-100 border border-base-300 shadow-sm"
        aria-label={dragLabel}
        disabled={disabled}
        {...attributes}
        {...listeners}
      >
        <span className="select-none text-base-content/50 text-xs leading-none" aria-hidden="true">
          ⋮⋮
        </span>
      </button>
      <img
        src={url}
        alt={alt}
        className="size-20 object-cover rounded-lg border border-base-300"
        draggable={false}
      />
      {onRemove && (
        <button
          type="button"
          className="btn btn-error btn-xs btn-circle absolute -top-1 -right-1 opacity-0 group-hover:opacity-100 transition-opacity"
          onClick={() => onRemove()}
          disabled={disabled}
          aria-label={removeLabel}
        >
          ×
        </button>
      )}
    </div>
  );
}

/**
 * Drag-and-drop thumbnail grid for admin product/pack images.
 * Supports saved images (API reorder) or pending File[] on create (local only).
 */
export default function AdminSortableImageGrid({
  images = null,
  pendingFiles = null,
  onReorderImages = null,
  onReorderPending = null,
  onRemoveImage = null,
  onRemovePending = null,
  disabled = false,
  thumbnailAlt = '',
  pendingAlt = '',
  dragLabel = '',
  removeLabel = '',
  reorderHint = '',
}) {
  const isPending = Array.isArray(pendingFiles);
  const [items, setItems] = useState(() =>
    isPending ? (pendingFiles ?? []) : (images ?? []),
  );
  const [pendingUrls, setPendingUrls] = useState([]);

  useEffect(() => {
    setItems(isPending ? (pendingFiles ?? []) : (images ?? []));
  }, [isPending, images, pendingFiles]);

  useEffect(() => {
    if (!isPending) {
      setPendingUrls([]);
      return undefined;
    }
    const urls = (items ?? []).map((file) => URL.createObjectURL(file));
    setPendingUrls(urls);
    return () => {
      urls.forEach((url) => URL.revokeObjectURL(url));
    };
  }, [isPending, items]);

  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 8 } }),
    useSensor(KeyboardSensor, {
      coordinateGetter: sortableKeyboardCoordinates,
    }),
  );

  const ids = isPending
    ? items.map((_, i) => `pending-${i}`)
    : items.map((img) => String(img.id));

  const handleDragEnd = (event) => {
    const { active, over } = event;
    if (disabled || !over || active.id === over.id) {
      return;
    }
    const oldIndex = ids.indexOf(String(active.id));
    const newIndex = ids.indexOf(String(over.id));
    if (oldIndex < 0 || newIndex < 0) {
      return;
    }
    const next = arrayMove(items, oldIndex, newIndex);
    setItems(next);
    if (isPending) {
      onReorderPending?.(next);
    } else {
      onReorderImages?.(next.map((img) => img.id));
    }
  };

  if (!items.length) {
    return null;
  }

  return (
    <div className="space-y-2">
      {reorderHint ? (
        <p className="text-xs text-base-content/60">{reorderHint}</p>
      ) : null}
      <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
        <SortableContext items={ids} strategy={rectSortingStrategy}>
          <div className="flex flex-wrap gap-3">
            {items.map((item, i) => {
              if (isPending) {
                return (
                  <SortableThumb
                    key={ids[i]}
                    id={ids[i]}
                    url={pendingUrls[i] || ''}
                    alt={pendingAlt}
                    dragLabel={dragLabel}
                    removeLabel={removeLabel}
                    disabled={disabled}
                    onRemove={onRemovePending ? () => onRemovePending(i) : null}
                  />
                );
              }
              return (
                <SortableThumb
                  key={ids[i]}
                  id={ids[i]}
                  url={item.url}
                  alt={thumbnailAlt}
                  dragLabel={dragLabel}
                  removeLabel={removeLabel}
                  disabled={disabled}
                  onRemove={onRemoveImage ? () => onRemoveImage(item.id) : null}
                />
              );
            })}
          </div>
        </SortableContext>
      </DndContext>
    </div>
  );
}
