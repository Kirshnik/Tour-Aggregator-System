import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { MapPin } from "lucide-react";

interface SearchFormProps {
  onSearch: (searchData: SearchData) => void;
}

export interface SearchData {
  destination: string;
}

const SearchForm = ({ onSearch }: SearchFormProps) => {
  const [searchData, setSearchData] = useState<SearchData>({
    destination: ""
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSearch(searchData);
  };

  return (
    <form onSubmit={handleSubmit} className="bg-card/80 backdrop-blur-sm rounded-2xl p-8 shadow-2xl border border-safari-earth/20">
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div className="space-y-2">
          <Label htmlFor="destination" className="text-sm font-medium flex items-center gap-2">
            <MapPin className="w-4 h-4 text-primary" />
            Destination
          </Label>
          <Input
            id="destination"
            placeholder="e.g., Maasai Mara, Serengeti"
            value={searchData.destination}
            onChange={(e) => setSearchData({...searchData, destination: e.target.value})}
            className="h-12"
          />
        </div>
      </div>

      <div className="mt-6 flex justify-center">
        <Button 
          type="submit" 
          size="lg" 
          className="px-12 py-6 text-lg bg-gradient-to-r from-primary to-accent hover:from-primary/90 hover:to-accent/90 shadow-lg"
        >
          Search Safari Tours
        </Button>
      </div>
    </form>
  );
};

export default SearchForm;