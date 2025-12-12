import { Button } from "@/components/ui/button";
import { Card, CardContent, CardFooter, CardHeader } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { MapPin, Clock, Users, Star } from "lucide-react";

export interface Tour {
  id: string;
  company: string;
  title: string;
  destination: string;
  duration: string;
  tourType: "group" | "personal";
  price: number;
  rating: number;
  reviews: number;
  image: string;
  description: string;
  highlights: string[];
}

interface TourCardProps {
  tour: Tour;
  onSelect: (tour: Tour) => void;
}

const TourCard = ({ tour, onSelect }: TourCardProps) => {
  return (
    <Card className="overflow-hidden hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
      <div className="relative">
        <img 
          src={tour.image} 
          alt={tour.title}
          className="w-full h-48 object-cover"
        />
        <Badge 
          variant={tour.tourType === "group" ? "default" : "secondary"}
          className="absolute top-4 left-4"
        >
          {tour.tourType === "group" ? "Group Tour" : "Personal Tour"}
        </Badge>
      </div>
      
      <CardHeader className="pb-3">
        <div className="flex justify-between items-start">
          <div>
            <h3 className="font-bold text-lg line-clamp-2">{tour.title}</h3>
            <p className="text-sm text-muted-foreground font-medium">{tour.company}</p>
          </div>
          <div className="flex items-center gap-1">
            <Star className="w-4 h-4 fill-safari-gold text-safari-gold" />
            <span className="text-sm font-medium">{tour.rating}</span>
            <span className="text-xs text-muted-foreground">({tour.reviews})</span>
          </div>
        </div>
      </CardHeader>

      <CardContent className="space-y-3">
        <div className="flex items-center gap-4 text-sm text-muted-foreground">
          <div className="flex items-center gap-1">
            <MapPin className="w-4 h-4" />
            <span>{tour.destination}</span>
          </div>
          <div className="flex items-center gap-1">
            <Clock className="w-4 h-4" />
            <span>{tour.duration}</span>
          </div>
        </div>

        <p className="text-sm line-clamp-3">{tour.description}</p>

        <div className="space-y-2">
          <h4 className="text-sm font-medium">Highlights:</h4>
          <ul className="text-xs space-y-1">
            {tour.highlights.slice(0, 3).map((highlight, index) => (
              <li key={index} className="flex items-center gap-2">
                <span className="w-1.5 h-1.5 bg-primary rounded-full" />
                {highlight}
              </li>
            ))}
          </ul>
        </div>
      </CardContent>

      <CardFooter className="pt-0">
        <div className="flex justify-between items-center w-full">
          <div>
            <span className="text-2xl font-bold text-primary">KSH {tour.price.toLocaleString()}</span>
            <span className="text-sm text-muted-foreground ml-1">per person</span>
          </div>
          <Button 
            onClick={() => onSelect(tour)}
            className="bg-gradient-to-r from-primary to-accent hover:from-primary/90 hover:to-accent/90"
          >
            Book Now
          </Button>
        </div>
      </CardFooter>
    </Card>
  );
};

export default TourCard;