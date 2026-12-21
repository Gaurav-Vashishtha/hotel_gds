import { Star } from "lucide-react";
import { StarInfo } from "@/lib/api";

export default function StarRating({
  starInfo,
  size = 15,
}: {
  starInfo?: StarInfo;
  size?: number;
}) {
  if (!starInfo || starInfo.stars <= 0) {
    return null;
  }

  return (
    <span className="inline-flex items-center gap-0.5" title={starInfo.label}>
      {Array.from({ length: starInfo.stars }).map((_, i) => (
        <Star
          key={i}
          size={size}
          className="fill-amber-400 text-amber-400"
        />
      ))}
      {starInfo.half && (
        <span className="text-[11px] font-semibold text-amber-300 ml-0.5">+</span>
      )}
    </span>
  );
}
